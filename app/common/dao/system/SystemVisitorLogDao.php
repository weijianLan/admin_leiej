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
use app\common\model\system\SystemVisitorLog;
use think\facade\Db;
use think\Model;

/**
 * Class SystemVisitorLogDao
 * @package app\common\dao\system
 * @author blue
 * @day 2024-06-20
 */
class SystemVisitorLogDao extends BaseDao
{

    /**
     * @return BaseModel
     * @author bule
     * @day 2024-06-20
     */
    protected function getModel(): string
    {
        return SystemVisitorLog::class;
    }

    public function toDayIn($ip){
        $start = date("Y-m-d 00:00:00",strtotime(date("Y-m-d 00:00:00")) - 50400);
        $end = date("Y-m-d H:i:s");
        return SystemVisitorLog::getDB()->where('create_time','>=',$start)
            ->where('create_time','<=',$end)
            ->where('ip',$ip)->count();
    }

    public function add($data){
        return SystemVisitorLog::getDB()->insert($data);
    }

    public function getInfo($date,$times = []){
        if($date == 'today'){
            $start = date("Y-m-d 00:00:00",strtotime(date("Y-m-d H:i:s")) - 50400);
            $end = date("Y-m-d H:i:s",time()-50400);
        }elseif($date == 'yesterday'){
            $start = date("Y-m-d 00:00:00",strtotime(date("Y-m-d H:i:s",strtotime("-1 day"))) - 50400);
            $end = date("Y-m-d 23:59:59",strtotime(date("Y-m-d H:i:s",strtotime("-1 day"))) - 50400);
        }elseif($date == 'times'){
            $start = date("Y-m-d 00:00:00",strtotime($times['startTime']) - 50400);
            $end = date("Y-m-d 23:59:59",strtotime($times['endTime']) - 50400);
        }else{
            $start = date("Y-m-d 00:00:00",strtotime(date("Y-m-d H:i:s",strtotime("-1 week"))) - 50400);
            $end = date("Y-m-d H:i:s",time()-50400);
        }
        return SystemVisitorLog::getDB()->where('create_time','>=',$start)
            ->where('create_time','<=',$end)->count();
    }

    public function getToday()
    {
        $start = date("Y-m-d 00:00:00",strtotime(date("Y-m-d H:i:s")) - 50400);
        $end = date("Y-m-d H:i:s",time()-50400);
        return SystemVisitorLog::getDB()->where('create_time','>=',$start)
            ->where('create_time','<=',$end)->count();
    }

    public function getYesterday()
    {
        $start = date("Y-m-d 00:00:00",strtotime(date("Y-m-d H:i:s",strtotime("-1 day"))) - 50400);
        $end = date("Y-m-d 23:59:59",strtotime(date("Y-m-d H:i:s",strtotime("-1 day"))) - 50400);
        return SystemVisitorLog::getDB()->where('create_time','>=',$start)
            ->where('create_time','<=',$end)->count();
    }

    public function getWeek()
    {
        $start = date("Y-m-d 00:00:00",strtotime(date("Y-m-d H:i:s",strtotime("-1 week"))) - 50400);
        $end = date("Y-m-d H:i:s",time()-50400);
        return SystemVisitorLog::getDB()->where('create_time','>=',$start)
            ->where('create_time','<=',$end)->count();
    }

    public function getMoons()
    {
        $start = date("Y-m-d 00:00:00",strtotime(date("Y-m-d H:i:s",strtotime("-1 month"))) - 50400);
        $end = date("Y-m-d H:i:s",time()-50400);
        return SystemVisitorLog::getDB()->where('create_time','>=',$start)
            ->where('create_time','<=',$end)->count();
    }

    public function getYear()
    {
        $start = date("Y-m-d 00:00:00",strtotime(date("Y-m-d H:i:s",strtotime("-1 year"))) - 50400);
        $end = date("Y-m-d H:i:s",time()-50400);
        return SystemVisitorLog::getDB()->where('create_time','>=',$start)
            ->where('create_time','<=',$end)->count();
    }

    public function getMoon()
    {
        $start = date("Y-m-d 00:00:00",strtotime(date("Y-m-d H:i:s",strtotime("-1 month"))) - 50400);
        $end = date("Y-m-d H:i:s",time()-50400);
        return SystemVisitorLog::getDB()
            ->field(Db::raw('from_unixtime(unix_timestamp(create_time),\'%m-%d\') as time, count(DISTINCT ip) as total'))
            ->where('create_time','>=',$start)
            ->where('create_time','<=',$end)->group('time')
            ->order('time ASC')->select();
    }

}
