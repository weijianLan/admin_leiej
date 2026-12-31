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


namespace app\controller\admin;


use app\common\dao\system\SystemVisitorLogDao;
use app\common\model\store\order\StoreGroupOrder;
use app\common\repositories\store\order\StoreCartRepository;
use app\common\repositories\store\shipping\WarehouseRepository;
use app\common\repositories\system\sms\SystemExchangeRateRepository;
use crmeb\basic\BaseController;
use app\common\repositories\store\order\StoreOrderProductRepository;
use app\common\repositories\store\order\StoreOrderRepository;
use app\common\repositories\store\product\ProductRepository;
use app\common\repositories\system\config\ConfigClassifyRepository;
use app\common\repositories\system\config\ConfigRepository;
use app\common\repositories\system\config\ConfigValueRepository;
use app\common\repositories\system\merchant\MerchantCategoryRepository;
use app\common\repositories\system\merchant\MerchantRepository;
use app\common\repositories\user\UserRelationRepository;
use app\common\repositories\user\UserRepository;
use app\common\repositories\user\UserVisitRepository;
use crmeb\services\HttpService;
use crmeb\services\KeyMetricsService;
use crmeb\services\TrendMetricsService;
use DateTime;
use DateTimeZone;
use Swoole\Coroutine\Redis;
use think\App;
use think\facade\Cache;
use think\facade\Db;
use think\facade\Validate;

/**
 * Class Common
 * @package app\controller\admin
 * @author xaboy
 * @day 2020/6/25
 */
class Common extends BaseController
{

    private $offsetSeconds = 50400;

    /**
     * @return mixed
     * @author xaboy
     * @day 2020/6/25
     */
    public function main()
    {
        $times = $this->request->param(['startTime','endTime']);
        //$yesterday = $this->mainGroup('yesterday');
        //$lastWeek = $this->mainGroup(date('Y-m-d', strtotime('- 7day')));
//        $lastWeekRate = [];
//        foreach ($lastWeek as $k => $item) {
//            if($k == 'visitNum') continue;
//            $lastWeekRate[$k] = $this->getRate($item, $today[$k], 4);
//        }
        $userVisitRepository = app()->make(UserVisitRepository::class);
        if(isset($times['startTime']) && $times['startTime']){
            $times['endTime'] = strpos($times['endTime'], '?') !== false ? strstr($times['endTime'], '?', true) : $times['endTime'];
            $times['startTime'] = date("Y-m-d H:i:s",strtotime($times['startTime']));
            $times['endTime'] = date("Y-m-d H:i:s",strtotime($times['endTime']));
            $today = $this->mainGroup('times',$times);
            $carList = $userVisitRepository->dateVisitUserNumList('times',null,$times);
        }else{
            $today = $this->mainGroup('today');
            $carList = $userVisitRepository->dateVisitUserNumList('today');
        }
        $yesterday = [];
        $lastWeekRate = [];
        $res = compact('today', 'yesterday', 'lastWeekRate','carList','times');
        return app('json')->success($res);
        $res = Cache::store('file')->remember(self::class . '@main', function () {
            $today = $this->mainGroup('today');
            $yesterday = $this->mainGroup('yesterday');
            $lastWeek = $this->mainGroup(date('Y-m-d', strtotime('- 7day')));
            $lastWeekRate = [];
            foreach ($lastWeek as $k => $item) {
                $lastWeekRate[$k] = $this->getRate($item, $today[$k], 4);
            }
            return compact('today', 'yesterday', 'lastWeekRate');
        //}, 2000 + random_int(600, 1200));
        }, 100);
        return app('json')->success($res);
    }

    /**
     * @param $date
     * @return array
     * @author xaboy
     * @day 2020/6/25
     */
    protected function mainGroup($date,$times = [])
    {
        $userRepository = app()->make(UserRepository::class);
        $storeOrderRepository = app()->make(StoreOrderRepository::class);
        $merchantRepository = app()->make(MerchantRepository::class);
        $userVisitRepository = app()->make(UserVisitRepository::class);
        $userNum = $userRepository->newUserNum($date,$times);
        $payPrice = (float)$storeOrderRepository->dayOrderPrice($date,null,$times);
        $storeNum = (float)$merchantRepository->dateMerchantNum($date,$times);
        $visitUserNum = (float)$userVisitRepository->dateVisitUserNum($date,null,$times);
        //$visitNum = (float)$userVisitRepository->dateVisitNum($date);
        $visitor = app()->make(SystemVisitorLogDao::class);
        $visitNum = $visitor->getInfo($date,$times);

        return compact('payPrice', 'userNum', 'storeNum', 'visitUserNum', 'visitNum');
    }

    /**
     * @param StoreOrderRepository $repository
     * @return mixed
     * @author xaboy
     * @day 2020/6/25
     */
    public function order(StoreOrderRepository $repository)
    {
        $times = $this->request->param(['startTime','endTime']);
        if(isset($times['startTime']) && $times['startTime']){
            $today = $repository->dayOrderPriceGroup('times',null,$times)->toArray();
        }else{
            $today = $repository->dayOrderPriceGroup('today')->toArray();
            //$yesterday = $repository->dayOrderPriceGroup('yesterday')->toArray();
        }
        $today = array_combine(array_column($today, 'time'), array_column($today, 'price'));
        //$yesterday = array_combine(array_column($yesterday, 'time'), array_column($yesterday, 'price'));
        $time = getTimes();
        $order = [];
        foreach ($time as $item) {
            $order[] = [
                'time' => $item,
                'today' => $today[$item] ?? 0,
                //'yesterday' => $yesterday[$item] ?? 0,
            ];
        }
        if(isset($timts['startTime']) && $times['startTime']){
            $todayPrice = $repository->dayOrderPrice('times',null,$timts);
        }else{
            $todayPrice = $repository->dayOrderPrice('today');
        }

        //$yesterdayPrice = $repository->dayOrderPrice('yesterday');
        return app('json')->success(compact('order', 'todayPrice'));
        //return app('json')->success(compact('order', 'todayPrice', 'yesterdayPrice'));
    }

    /**
     * @param StoreOrderRepository $repository
     * @return mixed
     * @author xaboy
     * @day 2020/6/25
     */
    public function orderNum(StoreOrderRepository $repository)
    {
        $times = $this->request->param(['startTime','endTime']);
        if(isset($times['startTime']) && $times['startTime']){
            $orderNum = $repository->dayOrderNum('times',null,$times);
            $today = $repository->dayOrderNumGroup('times',null,$times)->toArray();
        }else{
            $orderNum = $repository->dayOrderNum('today');
            $today = $repository->dayOrderNumGroup('today')->toArray();
        }
        $yesterdayNum = $repository->dayOrderNum('yesterday');
        $today = array_combine(array_column($today, 'time'), array_column($today, 'total'));
        $monthOrderNum = $repository->dayOrderNum(date('Y/m/d', strtotime('first day of')) . ' 00:00:00' . '-' . date('Y/m/d H:i:s'));
        $beforeOrderNum = $repository->dayOrderNum(date('Y/m/01 00:00:00', strtotime('last Month')) . '-' . date('Y/m/d 00:00:00', strtotime('-1 day', strtotime('first day of'))));
        $monthRate = $this->getRate($beforeOrderNum, $monthOrderNum);
        $orderRate = $this->getRate($yesterdayNum, $orderNum);
        $time = getTimes();
        $data = [];
        foreach ($time as $item) {
            $data[] = [
                'total' => $today[$item] ?? 0,
                'time' => $item
            ];
        }
        $today = $data;
        return app('json')->success(compact('orderNum', 'today', 'monthOrderNum', 'monthRate', 'orderRate'));
    }

    /**
     * @param StoreOrderRepository $repository
     * @return mixed
     * @author xaboy
     * @day 2020/6/25
     */
    public function orderUser(StoreOrderRepository $repository)
    {
        $times = $this->request->param(['startTime','endTime']);
        if(isset($times['startTime']) && $times['startTime']){
            $orderNum = $repository->dayOrderUserNum('times',null,$times);
            $today = $repository->dayOrderUserGroup('times',null,$times)->toArray();
        }else{
            $orderNum = $repository->dayOrderUserNum('today');
            $today = $repository->dayOrderUserGroup('today')->toArray();
        }

        $yesterdayNum = $repository->dayOrderUserNum('yesterday');
        $today = array_combine(array_column($today, 'time'), array_column($today, 'total'));
        $monthOrderNum = $repository->dayOrderUserNum(date('Y/m/d', strtotime('first day of')) . ' 00:00:00' . '-' . date('Y/m/d H:i:s'));
        $beforeOrderNum = $repository->dayOrderUserNum(gmdate('Y/m/01 00:00:00', strtotime('last Month')) . '-' . date('Y/m/d 00:00:00', strtotime('-1 day', strtotime('first day of'))));
        $monthRate = $this->getRate($beforeOrderNum, $monthOrderNum);
        $orderRate = $this->getRate($yesterdayNum, $orderNum);
        $time = getTimes();
        $data = [];
        foreach ($time as $item) {
            $data[] = [
                'total' => $today[$item] ?? 0,
                'time' => $item
            ];
        }
        $today = $data;
        return app('json')->success(compact('orderNum', 'today', 'monthOrderNum', 'monthRate', 'orderRate'));
    }

    /**
     * @param StoreOrderProductRepository $repository
     * @return mixed
     * @author xaboy
     * @day 2020/6/25
     */
    public function merchantStock(StoreOrderProductRepository $repository)
    {
        $date = $this->request->param('date') ?: 'lately7';
        $times = $this->request->param(['startTime','endTime']);
        if(isset($times['startTime']) && $times['startTime']){
            $date = 'times';
            $total = $repository->dateProductNum($date,$times);
            $list = $repository->orderProductGroup($date,null,7,$times)->toArray();
        }else{
            $total = $repository->dateProductNum($date);
            $list = $repository->orderProductGroup($date)->toArray();
        }

        foreach ($list as &$item) {
            $item['rate'] = bcdiv($item['total'], $total, 2);
        }
        $res = compact('list', 'total');
        return app('json')->success($res);
        $res = Cache::store('file')->remember(self::class . '@merchantStock' . $date, function () use ($date, $repository) {
            $total = $repository->dateProductNum($date);
            $list = $repository->orderProductGroup($date)->toArray();
            foreach ($list as &$item) {
                $item['rate'] = bcdiv($item['total'], $total, 2);
            }

            return compact('list', 'total');
        }, 2000 + random_int(600, 1200));
        return app('json')->success($res);
    }

    /**
     * @param UserVisitRepository $repository
     * @return mixed
     * @author xaboy
     * @day 2020/6/25
     */
    public function merchantVisit(UserVisitRepository $repository)
    {
        $date = $this->request->param('date') ?: 'lately7';
        $times = $this->request->param(['startTime','endTime']);
        if(isset($times['startTime']) && $times['startTime']) {
            $date = 'times';
            $total = $repository->dateVisitMerchantTotal($date,$times);
            $list = $repository->dateVisitMerchantNum($date,7,$times)->toArray();
        }else{
            $total = $repository->dateVisitMerchantTotal($date);
            $list = $repository->dateVisitMerchantNum($date)->toArray();
        }
        foreach ($list as &$item) {
            $item['rate'] = bcdiv($item['total'], $total, 2);
        }
        return app('json')->success(compact('list', 'total'));
        $res = Cache::store('file')->remember(self::class . '@merchantVisit' . $date, function () use ($date, $repository) {
            $total = $repository->dateVisitMerchantTotal($date);
            $list = $repository->dateVisitMerchantNum($date)->toArray();
            foreach ($list as &$item) {
                $item['rate'] = bcdiv($item['total'], $total, 2);
            }
            return compact('list', 'total');
        }, 2000 + random_int(600, 1200));
        return app('json')->success($res);
    }

    /**
     * @param StoreOrderRepository $repository
     * @param MerchantCategoryRepository $merchantCategoryRepository
     * @return mixed
     * @author xaboy
     * @day 2020/6/25
     */
    public function merchantRate(StoreOrderRepository $repository, MerchantCategoryRepository $merchantCategoryRepository)
    {
        $date = $this->request->param('date') ?: 'lately7';
        $res = Cache::store('file')->remember(self::class . '@merchantRate' . $date, function () use ($repository, $merchantCategoryRepository, $date) {
            $total = $repository->dateOrderPrice($date);
            $list = $merchantCategoryRepository->dateMerchantPriceGroup($date)->toArray();
            $rate = 1;
            $pay_price = $total;
            foreach ($list as &$item) {
                $item['rate'] = bcdiv($item['pay_price'], $total, 2);
                $rate = bcsub($rate, $item['rate'], 2);
                $pay_price = bcsub($pay_price, $item['pay_price'], 2);
            }
            if ($rate > 0 && count($list)) {
                $list[] = [
                    'pay_price' => $pay_price,
                    'category_name' => '其他类',
                    'rate' => $rate
                ];
            }
            return compact('list', 'total');
        }, 2000 + random_int(600, 1200));

        return app('json')->success($res);
    }

    public function userData(UserRepository $repository, UserVisitRepository $visitRepository)
    {
        $date = $this->request->param('date', 'lately7');
        $startTime = $this->request->param('startTime');
        $endTime = $this->request->param('endTime');

        // 定义时区
        $mxTz = new \DateTimeZone('America/Mexico_City');
        $chinaTz = new \DateTimeZone('Asia/Shanghai');

        // 获取墨西哥当前日期（用于计算相对时间）
        $nowChina = new \DateTime('now', $chinaTz);
        $nowMx = clone $nowChina;
        $nowMx->setTimezone($mxTz);
        $todayMx = $nowMx->format('Y-m-d');

        // 确定查询的墨西哥日期范围
        if ($startTime && $endTime) {
            $mxStart = $startTime;
            $mxEnd = $endTime;
        } else {
            switch ($date) {
                case 'lately7':
                    $mxStart = (clone $nowMx)->modify('-6 days')->format('Y-m-d');
                    $mxEnd = $todayMx;
                    break;
                case 'lately30':
                    $mxStart = (clone $nowMx)->modify('-29 days')->format('Y-m-d');
                    $mxEnd = $todayMx;
                    break;
                case 'month':
                    $mxStart = $nowMx->format('Y-m-01');
                    $mxEnd = $todayMx;
                    break;
                default:
                    return app('json')->fail('参数错误');
            }
        }

        // 将墨西哥日期范围转换为中国时间范围（用于SQL查询）
        $chinaStart = $this->mxToChina($mxStart, true);
        $chinaEnd = $this->mxToChina($mxEnd, false);

        // 生成墨西哥日期列表（从 mxStart 到 mxEnd）
        $mxDateList = $this->getDateRangeMx($mxStart, $mxEnd);

        // 1. 查询每天新客户数（用户注册时间按墨西哥日期分组）
        $newUserSql = "SELECT DATE_FORMAT(DATE_SUB(create_time, INTERVAL 14 HOUR), '%Y-%m-%d') as mx_date, COUNT(*) as new_count
                   FROM eb_user
                   WHERE create_time BETWEEN '{$chinaStart}' AND '{$chinaEnd}'
                   GROUP BY mx_date";
        $newUserRaw = \think\facade\Db::query($newUserSql);
        $newMap = array_column($newUserRaw, 'new_count', 'mx_date');

        // 2. 查询每天独立访客数（访问记录按 uid 去重，按墨西哥日期分组）
        $visitorSql = "SELECT DATE_FORMAT(DATE_SUB(create_time, INTERVAL 14 HOUR), '%Y-%m-%d') as mx_date, COUNT(DISTINCT ip) as visitor_count
               FROM eb_user_visit
               WHERE create_time BETWEEN '{$chinaStart}' AND '{$chinaEnd}'
                 AND ip IS NOT NULL AND ip != ''
               GROUP BY mx_date";
        $visitorRaw = \think\facade\Db::query($visitorSql);
        $visitorMap = array_column($visitorRaw, 'visitor_count', 'mx_date');

        // 3. 计算每日总用户数（累计到当天的注册用户总数）
        // 先获取从开始时间之前的总用户基数
        $baseSql = "SELECT COUNT(*) as base FROM eb_user WHERE create_time < '{$chinaStart}'";
        $baseResult = \think\facade\Db::query($baseSql);
        $baseTotal = $baseResult[0]['base'] ?? 0;

        // 获取每日新增累计
        $accumulated = $baseTotal;
        $result = [];
        foreach ($mxDateList as $mxDate) {
            $new = $newMap[$mxDate] ?? 0;
            $accumulated += $new;
            $result[] = [
                'day'       => date('m-d', strtotime($mxDate)),
                'new'  => $new,
                'visit'   => $visitorMap[$mxDate] ?? 0,
                'total'=> $accumulated
            ];
        }

        return app('json')->success($result);
        //旧 260526改
        $date = $this->request->param('date') ?: 'lately7';
        $times = $this->request->param(['startTime','endTime']);
        if(isset($times['startTime']) && $times['startTime']){
            $newUserList = $repository->userNumGroup('times',$times)->toArray();
        }else{
            $newUserList = $repository->userNumGroup($date)->toArray();
        }

        $newUserList = array_combine(array_column($newUserList, 'time'), array_column($newUserList, 'new'));
        //$visitList = $visitRepository->dateVisitNumGroup($date)->toArray();
        //$visitList = array_combine(array_column($visitList, 'time'), array_column($visitList, 'total'));
        $visitor = app()->make(SystemVisitorLogDao::class);
        $visitList = $visitor->getMoon()->toArray();
        $visitList = array_combine(array_column($visitList, 'time'), array_column($visitList, 'total'));
        if(isset($times['startTime']) && $times['startTime']){
            $date = $times['startTime'];
            $base = $repository->beforeUserNum($times['startTime']);
            $time = getDatesBetweenTwoDays($times['startTime'], date('Y-m-d',strtotime($times['endTime'])));
        }else{
            $base = $repository->beforeUserNum(getStartModelTime($date));
            $time = getDatesBetweenTwoDays(getStartModelTime($date), date('Y-m-d'));
        }

        $userList = [];
        $before = $base;
        foreach ($time as $item) {
            $new = $newUserList[$item] ?? 0;
            $before += $new;
            $userList[] = [
                'total' => $before,
                'new' => $new,
                'visit' => $visitList[$item] ?? 0,
                'day' => $item
            ];
        }
        $res = $userList;
        return app('json')->success($res);
        $res = Cache::store('file')->remember(self::class . '@userData' . $date, function () use ($visitRepository, $repository, $date) {
            $newUserList = $repository->userNumGroup($date)->toArray();
            $newUserList = array_combine(array_column($newUserList, 'time'), array_column($newUserList, 'new'));
            //$visitList = $visitRepository->dateVisitNumGroup($date)->toArray();
            //$visitList = array_combine(array_column($visitList, 'time'), array_column($visitList, 'total'));
            $visitor = app()->make(SystemVisitorLogDao::class);
            $visitList = $visitor->getMoon()->toArray();
            $visitList = array_combine(array_column($visitList, 'time'), array_column($visitList, 'total'));
            $base = $repository->beforeUserNum(getStartModelTime($date));
            $time = getDatesBetweenTwoDays(getStartModelTime($date), date('Y-m-d'));
            $userList = [];
            $before = $base;
            foreach ($time as $item) {
                $new = $newUserList[$item] ?? 0;
                $before += $new;
                $userList[] = [
                    'total' => $before,
                    'new' => $new,
                    'visit' => $visitList[$item] ?? 0,
                    'day' => $item
                ];
            }
            return $userList;
        }, 2000 + random_int(600, 1200));

        return app('json')->success($res);
    }

    private function mxToChina(string $mxDate, bool $isStart): string
    {
        $mxTz = new \DateTimeZone('America/Mexico_City');
        $chinaTz = new \DateTimeZone('Asia/Shanghai');
        $mxDateTime = new \DateTime($mxDate . ($isStart ? ' 00:00:00' : ' 23:59:59'), $mxTz);
        $mxDateTime->setTimezone($chinaTz);
        return $mxDateTime->format('Y-m-d H:i:s');
    }

    /**
     * 生成日期范围数组
     * @param string $start
     * @param string $end
     * @return array
     */
    private function getDateRangeMx(string $start, string $end): array
    {
        $dates = [];
        $current = new \DateTime($start);
        $endDate = new \DateTime($end);
        while ($current <= $endDate) {
            $dates[] = $current->format('Y-m-d');
            $current->modify('+1 day');
        }
        return $dates;
    }

    public function userDataTab(UserRepository $repository, UserVisitRepository $visitRepository)
    {
        $date = $this->request->param('date') ?: 'lately7';
        $times = $this->request->param(['startTime','endTime']);
        if(isset($times['startTime']) && $times['startTime']){
            $newUserList = $repository->userNumGroup('times',$times)->toArray();
        }else{
            $newUserList = $repository->userNumGroup($date)->toArray();
        }

        $newUserList = array_combine(array_column($newUserList, 'time'), array_column($newUserList, 'new'));
        //$visitList = $visitRepository->dateVisitNumGroup($date)->toArray();
        //$visitList = array_combine(array_column($visitList, 'time'), array_column($visitList, 'total'));
        $visitor = app()->make(SystemVisitorLogDao::class);
        $visitList = $visitor->getMoon()->toArray();
        $visitList = array_combine(array_column($visitList, 'time'), array_column($visitList, 'total'));
        if(isset($times['startTime']) && $times['startTime']){
            $date = $times['startTime'];
            $base = $repository->beforeUserNum($times['startTime']);
            $time = getDatesBetweenTwoDays($times['startTime'], date('Y-m-d',strtotime($times['endTime'])));
        }else{
            $base = $repository->beforeUserNum(getStartModelTime($date));
            $time = getDatesBetweenTwoDays(getStartModelTime($date), date('Y-m-d'));
        }

        $userList = [];
        $before = $base;
        foreach ($time as $item) {
            $new = $newUserList[$item] ?? 0;
            $before += $new;
            $userList[] = [
                'total' => $before,
                'new' => $new,
                'visit' => $visitList[$item] ?? 0,
                'day' => $item
            ];
        }
        $res = $userList;
        return app('json')->success($res);
        $res = Cache::store('file')->remember(self::class . '@userData' . $date, function () use ($visitRepository, $repository, $date) {
            $newUserList = $repository->userNumGroup($date)->toArray();
            $newUserList = array_combine(array_column($newUserList, 'time'), array_column($newUserList, 'new'));
            //$visitList = $visitRepository->dateVisitNumGroup($date)->toArray();
            //$visitList = array_combine(array_column($visitList, 'time'), array_column($visitList, 'total'));
            $visitor = app()->make(SystemVisitorLogDao::class);
            $visitList = $visitor->getMoon()->toArray();
            $visitList = array_combine(array_column($visitList, 'time'), array_column($visitList, 'total'));
            $base = $repository->beforeUserNum(getStartModelTime($date));
            $time = getDatesBetweenTwoDays(getStartModelTime($date), date('Y-m-d'));
            $userList = [];
            $before = $base;
            foreach ($time as $item) {
                $new = $newUserList[$item] ?? 0;
                $before += $new;
                $userList[] = [
                    'total' => $before,
                    'new' => $new,
                    'visit' => $visitList[$item] ?? 0,
                    'day' => $item
                ];
            }
            return $userList;
        }, 2000 + random_int(600, 1200));

        return app('json')->success($res);
    }

    public function cartList(){
        $times = $this->request->param(['startTime','endTime']);
        $date = 'today';
        if(isset($times['startTime']) && $times['startTime']){
            $date = 'times';
        }
        [$page, $limit] = $this->getPage();
        $cart = app()->make(StoreCartRepository::class);
        $list = $cart->getDateList($page, $limit, $date, $times);
        return app('json')->success($list);
    }

    /**
     * @param $last
     * @param $today
     * @param int $scale
     * @return int|string|null
     * @author xaboy
     * @day 2020/6/25
     */
    protected function getRate($last, $today, $scale = 2)
    {
        if ($last == $today)
            return 0;
        else if ($last == 0)
            return $today;
        else if ($today == 0)
            return -$last;
        else
            return (float)bcdiv(bcsub($today, $last, $scale), $last, $scale);
    }

    public function exchangeRate(){
        return app('json')->success(app()->make(SystemExchangeRateRepository::class)->getLast());
    }

    /**
     * 申请授权
     * @return mixed
     */
    public function auth_apply()
    {
        $data = $this->request->params([
            ['company_name', ''],
            ['domain_name', ''],
            ['order_id', ''],
            ['phone', ''],
            ['label', 10],
            ['captcha', ''],
        ]);
        if (!$data['company_name']) {
            return app('json')->fail('请填写公司名称');
        }
        if (!$data['domain_name']) {
            return app('json')->fail('请填写授权域名');
        }
        if (!$data['phone']) {
            return app('json')->fail('请填写手机号码');
        }
        if (!$data['order_id']) {
            return app('json')->fail('请填写订单id');
        }
        if (!$data['captcha']) {
            return app('json')->fail('请填写验证码');
        }
        $res = HttpService::postRequest('http://authorize.crmeb.net/api/auth_apply', $data);
        if ($res === false) {
            return app('json')->fail('申请失败,服务器没有响应!');
        }
        $res = json_decode($res, true);
        if (isset($res['status'])) {
            if ($res['status'] == 400) {
                return app('json')->fail($res['msg'] ?? "申请失败");
            } else {
                return app('json')->success($res['msg'] ?? '申请成功', $res);
            }
        }
        return app('json')->fail("申请授权失败!");
    }

    public function uploadConfig(ConfigRepository $repository)
    {
        return app('json')->success(formToData($repository->uploadForm()));
    }

    public function saveUploadConfig(ConfigRepository $repository)
    {
        $formData = $this->request->post();
        if (!count($formData)) return app('json')->fail('保存失败');
        $repository->saveUpload($formData);

        return app('json')->success('保存成功');
    }

    public function loginConfig()
    {
        $login_logo = systemConfig('sys_login_logo');
        $menu_logo = systemConfig('sys_menu_logo');
        $menu_slogo = systemConfig('sys_menu_slogo');
        $login_title = systemConfig('sys_login_title');
        $login_banner = systemGroupData('sys_login_banner');
        return app('json')->success(compact('login_banner', 'login_logo', 'login_title', 'menu_slogo', 'menu_logo'));
    }

    public function version()
    {
        $sys_open_version = systemConfig('sys_open_version');
        return app('json')->success(['version' => get_crmeb_version('未知'), 'sys_open_version' => $sys_open_version === '' ? '1' : $sys_open_version]);
    }

    public function http_post($url,$data,$headers = null){
        $headers = ['Content-type: application/json;charset=UTF-8', 'Accept: application/json'];
        //if ($token) array_push($headers, "Authorization: {$token}");
        $data = json_encode($data, JSON_UNESCAPED_UNICODE);

        $curl = curl_init();
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_TIMEOUT, 5);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $data);
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        $result = curl_exec($curl);
        curl_close($curl);
        return json_decode($result, true);
    }


    //IMile 获取token
    public function getImileToken(){
        $param = ["grantType" => "clientCredential"];
        $info = $this->messageInfo($param);
        $url = env('IMILE.token_url', 'https://openapi.imile.com/auth/accessToken/grant');
        $res = $this->http_post($url,$info);
        return $res['data']['accessToken'];
    }

    //IMile 报文处理
    public function messageInfo($param,$token = ''){
        $customerId = env('IMILE.customer_id','C2103937201');
        $secretKey = env('IMILE.secre_key','MIICdwIBADANBgkqhkiG9w0BAQEFAASCAmEwggJdAgEAAoGBANEWXS0GCGNPBrxU');
        $time = time();
        $info = [
            'customerId' => $customerId,
            'signMethod' => "MD5",
            'format'   => "json",
            'version' => "1.0.0",
            'timestamp' => $time,
            'timeZone' => "+8"
        ];
        if($token) $info['accessToken'] = $token;
        $str = $secretKey;
        ksort($info);
        reset($info);
        foreach ($info as $k=>$v){
            $str .= $k . $v;
        }

        $param = json_encode($param,JSON_UNESCAPED_UNICODE);
        $param = str_replace("\\","",$param);
        $info['param'] = $param;
        $str .= $param . $secretKey;
        $info['sign'] = strtoupper(md5($str));
        return $info;
    }

    //IMile 创建物流单
    public function createIMile($order_id){
        $order = app()->make(StoreOrderRepository::class);
        $merchant = app()->make(MerchantRepository::class);
        $warehouse = app()->make(WarehouseRepository::class);
        $storeProduct = app()->make(StoreOrderProductRepository::class);
        $orderInfo = $order->getDetail($order_id);
        $mer_id = $orderInfo['mer_id'];
        if(!$mer_id){
            $warehouse_id = 0;
        }else{
            $merchantInfo = $merchant->merIdGet($mer_id);
            $warehouse_id = $merchantInfo['warehouse_id'];
        }

        if($warehouse_id != 0){
            $warehouseInfo = $warehouse->getWhere(['id'=>$warehouse_id]);
        }else{
            $warehouseInfo = $warehouse->getWhere(['sort'=>1]);
        }
        $address = explode('--',$orderInfo['user_address']); //$groupOrder->user_address
        $productList = $storeProduct->getSearch(['order_id' => $orderInfo['order_id']])->select()->toArray();
        $weightTotal = 0;
        $volumeTotal = 0;
        $box_long = 0;
        $box_wide = 0;
        $box_high = 0;
        $priceTotal = 0;
        $skuInfos = [];
        $totalNum = 0;
        foreach ($productList as $k=>$product){
            $sku = $product['cart_info']['productAttr'];
            if(!$sku['bar_code']){
                return ['return'=>['code'=>400],'commit'=>''];
            }
            $volume = $sku['box_long'] * $sku['box_wide'] * $sku['box_high'] * $product['product_num'];
            $volume = $volume > 0 ? $volume : 1;
            $_Weight = $volume / 5000;
            $volumeTotal += $volume;
            $weight = $sku['weight'] > $_Weight ? $sku['weight'] : $_Weight;
            $weightTotal += (int)$weight;
            $priceTotal += $sku['price'] * $orderInfo['total_num'];
            $skuInfos[] = [
                'skuNo' => $sku['unique'], // N 客户 SKU 编码
                'skuName' => $sku['bar_code'] .'*'. $sku['sku'], // Y SKU 名称
                'skuDesc' => '', // N 商品备注
                'skuQty' => $product['product_num'], // Y SKU 数量
                'skuDeclaredValue' => $sku['price'], // Y 单个 SKU 申报金额
                'skuWeight' => (int)$weight, // N 单个 SKU净重，单位：kg 收件国家为OMN 时必填
                'skuVolume' => (int)$volume,// N 单个 SKU 体积，单位：cm³
                'skuHsCode' => '', // N 海关编码 (TUR 必填)
                'skuUrl' => '', // N SKU 说明 Url
            ];
            $box_long += (int)$sku['box_long'];
            $box_wide += (int)$sku['box_wide'];
            $box_high += (int)$sku['box_high'];
            $totalNum += $product['product_num'];
        }

        $senderInfo = [
            'addressType' => 'warehouse', // Y 地点类型（customer-个人，warehouse-仓库，seller-卖家，dropOff-揽收点，CC-清关场地）
            'contactCompany' => $warehouseInfo['name'], // N 地点(公司)简称
            'contacts' => $warehouseInfo['name'], // Y 联系人
            'phone' => $warehouseInfo['phone'], // Y 联系电话
            'backupPhone' => $warehouseInfo['mobile'], // N 备用联系电话
            'country' => 'MEX', // Y 国家
            'province' => $warehouseInfo['prov'], // N 省
            'city' => $warehouseInfo['city'], // Y 城市
            'area' => $warehouseInfo['area'], // N 区
            'address' => $warehouseInfo['address'], // Y 详细地址
            'longitude' => '',// N Decimal(10,6) 地址经度:建议至多保留 6 位小数
            'latitude' => '', // N Decimal(10,6) 地址纬度:建议至多保留 6 位小数
            'email' => '', // N 邮箱
            'suburb' => '', // N 社区
            'zipCode' => $warehouseInfo['post_code'], // Y 邮编
            'street' => '', // N 街道名称
            'externalNo' => '', // N 街道号
            'internalNo' => '', // N 门牌号
        ];

        $consigneeInfo = [
            'addressType' => 'customer', // Y 地点类型 （customer-个人/warehouse-仓库/seller-卖家）
            'contactCompany' => 'LEIEJ', // N 地点(公司)简称
            'contacts' => $orderInfo['real_name'], // Y 联系人
            'phone' => $orderInfo['user_phone'], // Y 联系电话
            'backupPhone' => '', // N 备用联系电话
            'email' => '', // N 收件人邮箱
            'country' => 'MEX', // Y 国家
            'province' => $address[6], // N 省
            'city' => $address[5], // Y 城市
            'area' => $address[3], // N 区
            'address' => $address[2], // Y 详细地址
            'longitude' => '', // N Decimal(10,6) 地址经度:建议至多保留 6 位小数
            'latitude' => '', // N Decimal(10,6) 地址纬度:建议至多保留 6 位小数
            'suburb' => '', // N 社区
            'zipCode' => $address[4], // Y 邮编
            'street' => $address[0], // N 街道名称
            'externalNo' => '', // N 街道号
            'internalNo' => $address[1], // N 门牌号
            'idNo' => '', // N 身份证 ID
            'idCardFrontImg' => '', // N 身份证正面照片
            'idCardBackImg' => '', // N 身份证反面照片
        ];
        $serviceInfo = [
            'logisticsProductCode' => env('IMILE.logistics_code','LP210016'), // Y 物流产品编码，如果订单信息与物流产品编码冲突则会拒收此订单，请联系iMile 负责人获取编码
            'pickupService' => "1",  // N 是否需要提货增值服务（0-否, 1-是，默认 0）
            'expectedPickupDate' => '', // N 期望提货时间(yyyy-MM-dd)
            'deliveryService' => 'Delivery', // N 送货服务，默认 Delivery  Delivery：送货上门  Self：客户自提  Self-dropoff：顾客自送
            'deliveryRequirements' => '派送要求', // N 派送要求
        ];


        $packageInfo = [
            'goodsType' => 'Normal',  // Y 货物类别（Normal-无电普货，Sensitive-敏感货(化妆品/液体等)，Battery-带电货，PureBattery-纯电池/充电宝,File-文件，Parcel-包裹）
            'paymentMethod' => 'PPD',  // Y 预计货款支付方式（PPD-预付, Cash-现金, POS-刷卡)
            'collectingMoney' => "0", // Y 代收货款：支持两位小数  代收货款的币种 iMile 后台默认为目的国币种
            'clientDeclaredValue' => round($priceTotal,2), // Y 客户上传申报价值  Decimal(10,2)
            'clientDeclaredCurrency' => 'Local', // Y 客户申报价值币种（Local：本地币种, USD：美元，EUR：欧元）
            'productValue' => round($priceTotal,2),  // N 货品价值
            'productValueCurrency' => 'Local', // N 货品价值币种（Local：本地币种, USD：美元，EUR：欧元）
            'length' => $box_long, // N 包裹长度：单位 cm
            'width' => $box_wide, // N 包裹宽度：单位 cm
            'high' => $box_high, // N 包裹高度：单位 cm
            'totalVolume' => round($volumeTotal,2), // Y  Decimal(10,2) 包裹总体积：必须是大于 0 的数值；单位：cm³
            'grossWeight' => round($weightTotal,3), // Y Decimal(10,3) 毛重:必须是大于 0 的数值;单位：kg，最多保留3 位小数
        ];

        $param = [
            'orderNo' => $orderInfo['order_sn'],       //订单号码
            'orderType' => '100',  //订单类型 100:配送订单  200:退货订单  400:退款订单  800:转寄订单  1100:快递订单 1200:FM 订单
            'originalWaybillNo' => '',  //如果订单类型是转寄订单(forward)，则原运单号码必填
            //寄件人信息
            'senderInfo' => $senderInfo,
            //收件人信息
            'consigneeInfo' => $consigneeInfo,
            //服务信息
            'serviceInfo'  => $serviceInfo,
            //包裹信息
            'packageInfo' => $packageInfo,
            //商品明细列表
            'skuInfos' => $skuInfos,
        ];
        $token = $this->getImileToken();
        //sleep(1);
        $info = $this->messageInfo($param,$token);
        $url = env('IMILE.create_url','https://openapi.imile.com/client/order/v2/createOrder');
        $res = $this->http_post($url,$info);
        return ['return'=>$res,'commit'=>$param];
        return $res;
        return app('json')->success(['return'=>$res,'commit'=>$info]);
    }

    //IMile 删除物流单
    public function  delImile(){
        $param = [
            'orderCode' => 'LE2409120000331',  //订单编号
            'waybillNo' => '45141966609078',  //运单号
        ];
        $token = $this->getImileToken();
        sleep(1);
        $info = $this->messageInfo($param,$token);
        $url = env('IMILE.del_order_url','https://openapi.imile.com/client/order/deleteOrder');
        $res = $this->http_post($url,$info);
        if($res['code'] == '200'){
            return true;
        }else{
            return false;
        }
    }

    public function imileInfo(){
        $storeOrderRepository = app()->make(StoreOrderRepository::class);
        $orderList = $storeOrderRepository->getOrderList();
        $orderNoList = [];
        $allList = [];
        foreach ($orderList as $k=>$v){
            //$orderNoList[] = $v['order_sn'];
            $code = explode(',',$v['postage_code']);
            if(count($code) > 1){
                foreach ($code as $c){
                    $orderNoList[] = $c;
                    $allList[$c] = $v['order_id'];
                }
            }else{
                $orderNoList[] = $v['postage_code'];
                $allList[$v['postage_code']] = $v['order_id'];
            }

        }
        $param = [
            'orderType' => 1,  //1、运单号码  2、客户订单编号
            'language' => 1,
            'orderNo' => $orderNoList,  //运单号
        ];
        $token = $this->getImileToken();
        sleep(1);
        $info = $this->messageInfo($param,$token);
        $url = env('IMILE.order_info_url','https://openapi.imile.com/client/track/list');
        $res = $this->http_post($url,$info);
        $delivery = 0;
        if($res['code'] == '200'){
            $list = $res['data'];
            $redis = new Redis();
            $redis->connect(env('REDIS.REDIS_HOSTNAME'), env('REDIS.PORT'));
            $redis->auth(env('REDIS.REDIS_PASSWORD'));

            foreach ($list as $k=>$v){
                if($v['locusType'] == 'delivery'){
                    $redis->rPush('delivery:ids', $allList[$v['billNo']]);
                    $key = "order:delivery:".$allList[$v['billNo']];
                    if (!$redis->exists($key)) {
                        $param = [
                            'orderId' => $allList[$v['billNo']],
                            'send_time' => strtotime('+7 day')
                        ];
                        $redis->set($key, json_encode($param));
                        $delivery ++;
                    }
                }elseif ($v['locusType'] == 'cancelOrder'){
                    $storeOrderRes = app()->make(StoreOrderRepository::class);
                    $storeOrderRes->deliveryOrder($allList[$v['billNo']]);
                }
            }
        }
        return app('json')->success("本次查询物流单: ".count($allList).",待收货有: $delivery 条");
        //return app('json')->success(['return'=>$res,'commit'=>$orderNoList,'all'=>$allList]);
    }

    public function getKeyMetrics(KeyMetricsService $service)
    {
        $param = $this->request->param();
        $rule = [
            'time_type'  => 'require|in:day,week,month,year,custom',
            'start_date' => 'requireIf:time_type,custom|date',
            'end_date'   => 'requireIf:time_type,custom|date',
        ];
        $validate = Validate::rule($rule);
        if (!$validate->check($param)) {
            return app('json')->fail($validate->getError());
        }

        [$start, $end] = $this->getDateRange(
            $param['time_type'],
            $param['start_date'] ?? '',
            $param['end_date'] ?? ''
        );
        $chinaStart = $start . ' 00:00:00';
        $chinaEnd   = $end . ' 23:59:59';

        $result = $service->getMetrics($chinaStart, $chinaEnd);
        return app('json')->success($result);
    }

    /**
     * 趋势报表接口
     */
    public function trendData(TrendMetricsService $service)
    {
        $param = $this->request->param();
        $rule = [
            'time_type'  => 'require|in:day,week,month,year,custom',
            'start_date' => 'requireIf:time_type,custom|date',
            'end_date'   => 'requireIf:time_type,custom|date',
            'group_by'   => 'in:hour,day,week,month,year',   // 添加 year
            'compare_start' => 'date',
            'compare_end'   => 'date',
        ];
        $validate = Validate::rule($rule);
        if (!$validate->check($param)) {
            return app('json')->fail($validate->getError());
        }

        // 当前周期
        [$start, $end] = $this->getDateRange(
            $param['time_type'],
            $param['start_date'] ?? '',
            $param['end_date'] ?? ''
        );
        $chinaStart = $start;// . ' 00:00:00';
        $chinaEnd   = $end;// . ' 23:59:59';

        $groupBy = $param['group_by'] ?? $this->defaultGroupBy($param['time_type']);

        // 对比周期：优先使用前端传入，否则自动计算
        $chinaCompareStart = null;
        $chinaCompareEnd   = null;
        if (!empty($param['compare_start']) && !empty($param['compare_end'])) {
            $chinaCompareStart = $param['compare_start'] . ' 00:00:00';
            $chinaCompareEnd   = $param['compare_end'] . ' 23:59:59';
        } else {
            [$autoCompareStart, $autoCompareEnd] = $this->getAutoCompareRange($start, $end);
            if ($autoCompareStart && $autoCompareEnd) {
                $chinaCompareStart = $autoCompareStart . ' 00:00:00';
                $chinaCompareEnd   = $autoCompareEnd . ' 23:59:59';
            }
        }

        $result = $service->getTrendData($chinaStart, $chinaEnd, $groupBy, $chinaCompareStart, $chinaCompareEnd);
        return app('json')->success($result);
    }

    // ------------------ 辅助方法 ------------------
    private function getDateRange(string $type, string $customStart, string $customEnd): array
    {
        $now = new DateTime('now', new DateTimeZone('Asia/Shanghai'));
        switch ($type) {
            case 'day':
                $start = $end = $now->format('Y-m-d');
                break;
            case 'week':
                // 周一~周日
                $start = (clone $now)->modify('monday this week')->format('Y-m-d');
                $end   = (clone $now)->modify('sunday this week')->format('Y-m-d');
                break;
            case 'month':
                $start = $now->format('Y-m-01');
                $end   = $now->format('Y-m-t');
                break;
            case 'year':
                $start = $now->format('Y-01-01');
                $end   = $now->format('Y-12-31');
                break;
            default:
                $start = $customStart;
                $end   = $customEnd;
        }
        return [$start, $end];
    }

    private function getAutoCompareRange(string $start, string $end): array
    {
        $days = (strtotime($end) - strtotime($start)) / 86400 + 1;
        $prevEnd = date('Y-m-d', strtotime($start) - 86400);
        $prevStart = date('Y-m-d', strtotime($prevEnd) - ($days - 1) * 86400);
        return [$prevStart, $prevEnd];
    }

    private function defaultGroupBy(string $timeType): string
    {
        switch ($timeType) {
            case 'day': return 'hour';
            case 'week': return 'day';
            case 'month': return 'day';
            case 'year': return 'month';
            default: return 'day';
        }
    }

}
