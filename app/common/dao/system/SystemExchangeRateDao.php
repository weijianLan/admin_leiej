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


namespace app\common\dao\system;


use app\common\dao\BaseDao;
use app\common\model\BaseModel;
use app\common\model\system\SystemExchangeRate;
use think\db\exception\DbException;

/**
 * Class SystemExchangeRateDao
 * @package app\common\dao\system
 * @author blue
 * @day 2022-09-27
 */
class SystemExchangeRateDao extends BaseDao
{

    /**
     * @return BaseModel
     * @author xaboy
     * @day 2020-03-30
     */
    protected function getModel(): string
    {
        return SystemExchangeRate::class;
    }

    /**
     * @return array|mixed|\think\db\BaseQuery|\think\Model|null
     * @throws DbException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @author Blue
     * @day  2022/9/27
     */
    public function getLast()
    {
        return SystemExchangeRate::getDB()->order('exchange_id DESC')->find();
    }

    public function getMex()
    {
        return SystemExchangeRate::getDB()->order('exchange_id DESC')->value('mex');
    }

    public function getUsd()
    {
        return SystemExchangeRate::getDB()->order('exchange_id DESC')->value('usd');
    }

    public function getRmb()
    {
        return SystemExchangeRate::getDB()->order('exchange_id DESC')->value('rmb');
    }

}
