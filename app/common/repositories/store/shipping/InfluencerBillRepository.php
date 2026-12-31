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

namespace app\common\repositories\store\shipping;

use app\common\model\store\shipping\InfluencerOrder;
use app\common\repositories\BaseRepository;
use app\common\dao\store\shipping\InfluencerBillDao as dao;


/**
 * Class ExpressRepository
 * @package app\common\repositories\store\shipping
 * @day 2026/8/24
 * @mixin dao
 */
class InfluencerBillRepository extends BaseRepository
{

    /**
     * ExpressRepository constructor.
     * @param dao $dao
     */
    public function __construct(dao $dao)
    {
        $this->dao = $dao;
    }


    /**
     * @param int $value
     * @return bool
     * @author Blue
     * @day  2026/8/24
     */
    public function fieldExists(int $value)
    {
        return $this->dao->merFieldExists($this->dao->getPk(),$value);
    }

    /**
     * @param array $where
     * @param int $page
     * @param int $limit
     * @return array
     * @author Blue
     */
    public function search(array $where,int $page, int $limit)
    {
        $query = $this->dao->search($where);
        $query = $query->alias('b')->field('b.*,i.name,i.influencer_id')//,so.real_name
        ->leftJoin('influencer i','i.influencer_id=b.influencer_id');
        $count = $query->count();
        $list = $query->page($page, $limit)->select();

        return compact('count', 'list');
    }

    public function idFind($id){
        return InfluencerOrder::getDB()->where('order_id',$id)->find();
    }

}
