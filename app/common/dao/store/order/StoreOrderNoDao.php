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


namespace app\common\dao\store\order;


use app\common\dao\BaseDao;
use app\common\model\store\order\StoreOrderNo;

class StoreOrderNoDao extends BaseDao
{

    protected function getModel(): string
    {
        return StoreOrderNo::class;
    }

    public function search($id)
    {
        return $query = StoreOrderNo::getDB()->where('id', $id);
    }

    public function getNo($id=1)
    {
        return $query = StoreOrderNo::getDB()->where('store_id', $id);
    }
}
