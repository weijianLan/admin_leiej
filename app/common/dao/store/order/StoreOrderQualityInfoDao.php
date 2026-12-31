<?php


namespace app\common\dao\store\order;


use app\common\dao\BaseDao;
use app\common\model\store\order\StoreOrderQualityInfo;

class StoreOrderQualityInfoDao  extends BaseDao
{
    protected function getModel(): string
    {
        return StoreOrderQualityInfo::class;
    }
}
