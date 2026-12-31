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


namespace app\common\repositories\store\order;


use app\common\dao\store\order\StoreOrderNoDao;
use app\common\repositories\BaseRepository;

/**
 * Class StoreRefundStatusRepository
 * @package app\common\repositories\store\order
 * @author xaboy
 * @day 2020/6/12
 */
class StoreOrderNoRepository extends BaseRepository
{
    /**
     * StoreRefundStatusRepository constructor.
     * @param StoreOrderNoDao $dao
     */
    public function __construct(StoreOrderNoDao $dao)
    {
        $this->dao = $dao;
    }


    public function getNo($id=1)
    {
        $query = $this->dao->getNo($id);
        $list = $query->find();
        $this->dao->getNo($id)->update(['number'=>(int)$list['number'] +1]);
        return $list['number'];
    }
}
