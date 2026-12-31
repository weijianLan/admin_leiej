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


namespace app\common\repositories\store;


use app\common\dao\store\MexicoAreaDao;
use app\common\model\store\MexicoArea;
use app\common\repositories\BaseRepository;

/**
 * @mixin MexicoAreaDao
 */
class MexicoAreaRepository extends BaseRepository
{
    public function __construct(MexicoAreaDao $dao)
    {
        $this->dao = $dao;
    }

    public function getChildren($pid)
    {
        return $this->search(['pid' => $pid])->order('name ASC')->select();
    }

    public function allOptions()
    {
        $data = MexicoArea::getDB()->where('type','city')->column('name', 'id');
        $options = [];
        foreach ($data as $value => $label) {
            $options[] = compact('value', 'label');
        }
        return $options;
    }

    public function options()
    {
        return MexicoArea::getDB()->where('type','city')->select();
    }

    public function CityGetCode($city)
    {
        return MexicoArea::getDB()->where('name',$city)->value('code');
    }
}
