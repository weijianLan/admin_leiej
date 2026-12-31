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
use app\common\model\store\shipping\InfluencerLink as model;

class InfluencerLinkDao  extends BaseDao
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
        $query = ($this->getModel()::getDB())->when(isset($where['influencer_id']) && $where['influencer_id'],function($query)use($where){
                $query->where('i.influencer_id',$where['influencer_id']);
            })->when(isset($where['keyword']) && $where['keyword'],function($query)use($where){
            $query->whereLike('i.name|l.link_code|l.type_id','%' . $where['keyword'] . '%');
        })->when(isset($where['status']) && $where['status'],function($query)use($where){
            $query->where('l.status',$where['status']);
        })->when(isset($where['typet_id']) && $where['typet_id'],function($query)use($where){
            $query->where('l.type_id',$where['typet_id']);
        });
        return $query->order('l.influencer_link_id DESC');
    }
}
