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


namespace app\common\dao\store;


use app\common\dao\BaseDao;
use app\common\model\BaseModel;
use app\common\model\store\MexicoArea;

class MexicoAreaDao extends BaseDao
{

    protected function getModel(): string
    {
        return MexicoArea::class;
    }

    public function search(array $where)
    {
        return MexicoArea::getDB()->when(isset($where['pid']) && $where['pid'] !== '', function ($query) use ($where) {
            $query->where('parent_id', $where['pid']);
        })->when(isset($where['address']) && $where['address'] !== '', function ($query) use ($where) {
            $address = explode('/', trim($where['address'], '/'));
            $p = array_shift($address);
            if (mb_strlen($p) - 1 === mb_strpos($p, '省')) {
                $p = mb_substr($p, 0, -1);
            }
            $pcity = $this->search([])->where('name', $p)->find();
            if ($pcity) {
                $query->whereLike('path', "/{$pcity->id}/%");
            }
            $query->where(function ($query) use ($address) {
                foreach ($address as $item) {
                    if ($item) {
                        $query->whereOr('name', $item);
                    }
                }
            });
        });
    }

    public function getCityList(MexicoArea $city)
    {
        if (!$city->parent_id) return [$city];
        $lst = $this->search([])->where('id', 'in', explode('/', trim($city->path, '/')))->order('name ASC')->select();
        $lst[] = $city;
        return $lst;
    }
}
