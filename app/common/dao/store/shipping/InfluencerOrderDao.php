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
use app\common\model\store\shipping\InfluencerOrder as model;

class InfluencerOrderDao  extends BaseDao
{
    /**
     * @return string
     * @author Blue
     * @day  2026/8/12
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
     * @day  2026/8/12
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
     * @day  2026/8/12
     */
    public function search(array $where)
    {
        $query = ($this->getModel()::getDB())
            ->when(
                (!empty($where['influencer_link_id']) || !empty($where['influencer_id'])),
                function($query) use ($where) {
                    $query->where(function ($attribution) use ($where) {
                        if (!empty($where['influencer_link_id'])) {
                            $attribution->whereIn('o.influencer_link_id', $where['influencer_link_id']);
                        }
                        if (!empty($where['influencer_id'])) {
                            if (!empty($where['influencer_link_id'])) {
                                $attribution->whereOr('o.influencer_id', $where['influencer_id']);
                            } else {
                                $attribution->where('o.influencer_id', $where['influencer_id']);
                            }
                        }
                    });
            })->when(isset($where['attribution_type']) && $where['attribution_type'] !== '',function($query)use($where){
                $query->where('o.attribution_type',$where['attribution_type']);
            })->when(isset($where['date']) && $where['date'],function($query)use($where){
                getModelTime($query, $where['date'], 'o.create_time');
            })->when(isset($where['date_range']) && in_array((int)$where['date_range'], [7, 30], true), function ($query) use ($where) {
                $query->where('o.create_time', '>=', date('Y-m-d H:i:s', strtotime('-' . (int)$where['date_range'] . ' days')));
            })->when(isset($where['settle_status']) && $where['settle_status'] !== '', function ($query) use ($where) {
                $query->where('o.settle_status', (int)$where['settle_status']);
            })->when(isset($where['order_paid']) && $where['order_paid'] !== '', function ($query) use ($where) {
                $query->where('so.paid', (int)$where['order_paid']);
            });
        return $query->order('influencer_order_id DESC');
    }

    public function orderIdUpdate($orderId,$data){
        return ($this->getModel()::getDB())->where('order_id',$orderId)->update($data);
    }

    public function linkIn($id,$where){
        return ($this->getModel()::getDB())->where('influencer_link_id',$id)
            ->when(isset($where['date']) && $where['date'],function($query)use($where){
            getModelTime($query, $where['date'], 'create_time');
        })->field('order_id')->select();
    }

    public function getUnpaidStats($ids, int $influencerId = 0)
    {
        if (empty($ids) && !$influencerId) {
            return ['unpaid_amount' => 0, 'unpaid_commission' => 0];
        }
        $row = ($this->getModel()::getDB())
            ->where(function ($query) use ($ids, $influencerId) {
                if (!empty($ids)) {
                    $query->whereIn('influencer_link_id', $ids);
                }
                if ($influencerId) {
                    if (!empty($ids)) {
                        $query->whereOr('influencer_id', $influencerId);
                    } else {
                        $query->where('influencer_id', $influencerId);
                    }
                }
            })
            ->where('settle_status', 0)
            ->field(
                'IFNULL(SUM(pay_price), 0) AS unpaid_amount, IFNULL(SUM(commission_money), 0) AS unpaid_commission'
            )
            ->find();
        return [
            'unpaid_amount'     => $row ? (float)$row['unpaid_amount'] : 0,
            'unpaid_commission' => $row ? (float)$row['unpaid_commission'] : 0,
        ];
    }
}
