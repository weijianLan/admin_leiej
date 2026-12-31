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


namespace app\common\repositories\system\sms;


use app\common\dao\system\SystemExchangeRateDao;
use app\common\repositories\BaseRepository;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;

/**
 * Class SystemExchangeRateRepository
 * @package app\common\repositories\system\sms
 * @author blue
 * @day 2020-05-18
 * @mixin SystemExchangeRateDao
 */
class SystemExchangeRateRepository extends BaseRepository
{
    /**
     * @var SystemExchangeRateDao
     */
    protected $dao;


    /**
     * SmsRecordRepository constructor.
     * @param SystemExchangeRateDao $dao
     */
    public function __construct(SystemExchangeRateDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * @return array|mixed|\think\db\BaseQuery|\think\Model|null
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author Blue
     * @day  2022/9/27
     */
    public function getLast()
    {
        return $this->dao->getLast();
    }

    public function getMex($lang)
    {
        if ($lang != 'spanish'){
            if($lang == 'english'){
                return $this->dao->getUsd();
            }else{
                return $this->dao->getRmb();
            }
        }else{
            return 1;
        }

    }


}
