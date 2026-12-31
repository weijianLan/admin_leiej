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


namespace app\controller\merchant;


use app\common\dao\system\SystemVisitorLogDao;
use app\common\repositories\user\UserRepository;
use crmeb\basic\BaseController;
use app\common\repositories\store\order\StoreOrderProductRepository;
use app\common\repositories\store\order\StoreOrderRepository;
use app\common\repositories\store\product\ProductRepository;
use app\common\repositories\user\UserRelationRepository;
use app\common\repositories\user\UserVisitRepository;
use crmeb\services\ImageWaterMarkService;
use crmeb\services\upload\storage\Cloudflare;
use crmeb\services\UploadService;
use DateTime;
use DateTimeZone;
use think\App;
use think\facade\Cache;
use think\facade\Db;

/**
 * Class Common
 * @package app\controller\merchant
 * @author xaboy
 * @day 2020/6/25
 */
class Common extends BaseController
{
    /**
     * @var int|null
     */
    protected $merId;

    /**
     * Common constructor.
     * @param App $app
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->merId = $this->request->merId() ?: null;
    }

    /**
     * @param null $merId
     * @return mixed
     * @author xaboy
     * @day 2020/6/25
     */
    public function main($merId = null)
    {
        $today = $this->mainGroup('today', $merId ?? $this->merId);
        $yesterday = $this->mainGroup('yesterday', $merId ?? $this->merId);
        $lastWeek = $this->mainGroup(date('Y-m-d', strtotime('- 7day')), $merId ?? $this->merId);
        $lastWeekRate = [];
        foreach ($lastWeek as $k => $item) {
            if ($item == $today[$k])
                $lastWeekRate[$k] = 0;
            else if ($item == 0)
                $lastWeekRate[$k] = $today[$k];
            else if ($today[$k] == 0)
                $lastWeekRate[$k] = -$item;
            else
                $lastWeekRate[$k] = (float)bcdiv(bcsub($today[$k], $item, 4), $item, 4);
        }
        $day = date('Y-m-d');
        return $merId ? compact('today', 'yesterday', 'lastWeekRate', 'day') : app('json')->success(compact('today', 'yesterday', 'lastWeekRate', 'day'));
    }

    /**
     * @param $date
     * @param $merId
     * @return array
     * @author xaboy
     * @day 2020/6/25
     */
    public function mainGroup($date, $merId)
    {
        $userVisitRepository = app()->make(UserVisitRepository::class);
        $repository = app()->make(StoreOrderRepository::class);
        $relationRepository = app()->make(UserRelationRepository::class);
        $orderNum = (float)$repository->dayOrderNum($date, $merId);
        $payPrice = (float)$repository->dayOrderPrice($date, $merId);
        $payUser = (float)$repository->dayOrderUserNum($date, $merId);
        $visitNum = (float)$userVisitRepository->dateVisitUserNum($date, $merId);
        $likeStore = (float)$relationRepository->dayLikeStore($date, $merId);
        return compact('orderNum', 'payPrice', 'payUser', 'visitNum', 'likeStore');
    }

    /**
     * @param StoreOrderRepository $repository
     * @return mixed
     * @author xaboy
     * @day 2020/6/25
     */
    public function order(StoreOrderRepository $repository)
    {
        $date = $this->request->param('date') ?: 'lately7';

        $res = Cache::store('file')->remember(self::class . '@order' . $this->merId . $date, function () use ($repository, $date) {
            $time = getDatesBetweenTwoDays(getStartModelTime($date), date('Y-m-d'));
            $list = $repository->orderGroupNum($date, $this->merId)->toArray();
            $list = array_combine(array_column($list, 'day'), $list);
            $data = [];
            foreach ($time as $item) {
                $data[] = [
                    'day' => $item,
                    'total' => $list[$item]['total'] ?? 0,
                    'user' => $list[$item]['user'] ?? 0,
                    'pay_price' => $list[$item]['pay_price'] ?? 0
                ];
            }
            return $data;
        }, 2000 + random_int(600, 1200));

        return app('json')->success($res);
    }

    /**
     * @param UserRelationRepository $repository
     * @param StoreOrderRepository $orderRepository
     * @param UserVisitRepository $userVisitRepository
     * @return \think\response\Json
     * @author xaboy
     * @day 2020/9/24
     */
    public function user(StoreOrderRepository $orderRepository, UserVisitRepository $userVisitRepository)
    {
        $date = $this->request->param('date', 'today');
        $times = $this->request->param(['startTime', 'endTime']);

        // 墨西哥时区（用于获取当前墨西哥日期）
        $mxTz = new DateTimeZone('America/Mexico_City');
        $chinaTz = new DateTimeZone('Asia/Shanghai');
        $nowChina = new DateTime('now', $chinaTz);
        $nowMx = clone $nowChina;
        $nowMx->setTimezone($mxTz);
        $todayMx = $nowMx->format('Y-m-d');

        // 确定墨西哥日期范围
        if (!empty($times['startTime']) && !empty($times['endTime'])) {
            $mxStart = $times['startTime'];
            $mxEnd = $times['endTime'];
        } else {
            switch ($date) {
                case 'today':
                    $mxStart = $mxEnd = $todayMx;
                    break;
                case 'lately7':
                    $mxStart = (clone $nowMx)->modify('-6 days')->format('Y-m-d');
                    $mxEnd = $todayMx;
                    break;
                case 'month':
                    $mxStart = (clone $nowMx)->modify('-29 days')->format('Y-m-d');
                    $mxEnd = $todayMx;
                    break;
                case 'year':
                    $mxStart = $nowMx->format('Y-01-01');
                    $mxEnd = $todayMx;
                    break;
                case 'lately30':
                    $mxStart = (clone $nowMx)->modify('-29 days')->format('Y-m-d');
                    $mxEnd = $todayMx;
                    break;
                default:
                    return app('json')->fail('日期参数错误');
            }
        }

        // 转换为中国时间范围（14小时偏移）
        $chinaStart = date('Y-m-d H:i:s', strtotime($mxStart . ' 00:00:00') + 14 * 3600);
        $chinaEnd   = date('Y-m-d H:i:s', strtotime($mxEnd . ' 23:59:59') + 14 * 3600);

        // 1. 访客人数（独立访客）
//        $visitUser = Db::name('user_visit')
//            ->whereBetweenTime('create_time', $chinaStart, $chinaEnd)
//            ->count('DISTINCT uid');
        $visitUser = Db::table('eb_user_visit')
            ->whereBetweenTime('create_time', $chinaStart, $chinaEnd)
            ->whereNotNull('ip')
            ->where('ip', '<>', '')
            ->group('ip')
            ->count();

        // 2. 下单人数（所有订单，不限支付状态）
        $query = Db::table('eb_store_order')
            ->whereBetweenTime('create_time', $chinaStart, $chinaEnd);
        if (!empty($this->merId)) {
            $query->where('mer_id', $this->merId);
        }
        $orderUser = $query->group('uid')->count();

        // 3. 下单金额
        $queryPrice = Db::table('eb_store_order')
            ->whereBetweenTime('create_time', $chinaStart, $chinaEnd);
        if (!empty($this->merId)) {
            $queryPrice->where('mer_id', $this->merId);
        }
        $orderPrice = $queryPrice->sum('total_price');
        $orderPrice = round($orderPrice, 2);

        // 4. 支付人数（已支付订单）
        $queryUser = Db::table('eb_store_order')
            ->where('paid', 2)
            ->whereBetweenTime('pay_time', $chinaStart, $chinaEnd);
        if (!empty($this->merId)) {
            $queryUser->where('mer_id', $this->merId);
        }
        $payOrderUser = $queryUser->distinct(true)
            ->count('uid');

        // 5. 支付金额
        $queryOrderPrice = Db::table('eb_store_order')
            ->where('paid', 2)
            ->whereBetweenTime('pay_time', $chinaStart, $chinaEnd);
        if (!empty($this->merId)) {
            $queryOrderPrice->where('mer_id', $this->merId);
        }
        $payOrderPrice = $queryOrderPrice->sum('total_price');
        $payOrderPrice = round($payOrderPrice, 2);

        // 6. 访客-下单转化率
        $orderRate = $visitUser > 0 ? round($orderUser / $visitUser, 4) : 0;

        // 7. 客单价
        $userRate = $payOrderUser > 0 ? round($payOrderPrice / $payOrderUser, 2) : 0;

        // 8. 下单-支付转化率
        $payOrderRate = $orderUser > 0 ? round($payOrderUser / $orderUser, 4) : 0;

        $res = compact('visitUser', 'orderUser', 'orderPrice', 'payOrderUser', 'payOrderPrice', 'payOrderRate', 'userRate', 'orderRate','chinaStart','chinaEnd');
        return app('json')->success($res);
        //旧 260526改
        $date = $this->request->param('date', 'today') ?: 'today';
        $times = $this->request->param(['startTime','endTime']);
        $visitor = app()->make(SystemVisitorLogDao::class);
        if($date == 'lately30'){
            $visitUser = $visitor->getMoons();
        }elseif($date == 'lately7'){
            $visitUser = $visitor->getWeek();
        }elseif($date == 'month'){
            $visitUser = $visitor->getMoons();
        }elseif($date == 'year'){
            $visitUser = $visitor->getYear();
        }else{
            $visitUser = $visitor->getToday();
        }
        if(isset($times['startTime']) && $times['startTime']){
            $date = 'times';
            $orderUser = $orderRepository->orderUserNum($date, null, $this->merId,$times);
            $orderPrice = $orderRepository->orderPrice($date, null, $this->merId,$times);
            $payOrderUser = $orderRepository->orderUserNum($date, 2, $this->merId,$times);
            $payOrderPrice = $orderRepository->orderPrice($date, 2, $this->merId,$times);
        }else{
            $orderUser = $orderRepository->orderUserNum($date, null, $this->merId);
            $orderPrice = $orderRepository->orderPrice($date, null, $this->merId);
            $payOrderUser = $orderRepository->orderUserNum($date, 2, $this->merId);
            $payOrderPrice = $orderRepository->orderPrice($date, 2, $this->merId);
        }

        $userRate = $payOrderUser ? bcdiv($payOrderPrice, $payOrderUser, 2) : 0;
        //$orderRate = $visitUser ? bcdiv($orderUser, $visitUser, 2) : 0;
        $orderRate = $visitUser ? ceil(($orderUser/$visitUser) * 100) / 100 : 0;
        $payOrderRate = $orderUser ? bcdiv($payOrderUser, $orderUser, 2) : 0;
        $res = compact('visitUser', 'orderUser', 'orderPrice', 'payOrderUser', 'payOrderPrice', 'payOrderRate', 'userRate', 'orderRate');
        return app('json')->success($res);
        $res = Cache::store('file')->remember(self::class . '@user' . $this->merId . $date, function () use ($orderRepository, $userVisitRepository, $date) {
            //$visitUser = $userVisitRepository->dateVisitUserNum($date, $this->merId);
            $visitor = app()->make(SystemVisitorLogDao::class);
            $visitUser = $visitor->getToday();
            $orderUser = $orderRepository->orderUserNum($date, null, $this->merId);
            $orderPrice = $orderRepository->orderPrice($date, null, $this->merId);
            $payOrderUser = $orderRepository->orderUserNum($date, 1, $this->merId);
            $payOrderPrice = $orderRepository->orderPrice($date, 1, $this->merId);
            //$userRate = $payOrderUser ? bcdiv($payOrderPrice, $payOrderUser, 2) : 0;
            $userRate = $visitUser ? $visitUser : 0;
            $orderRate = $visitUser ? bcdiv($orderUser, $visitUser, 2) : 0;
            $payOrderRate = $orderUser ? bcdiv($payOrderUser, $orderUser, 2) : 0;

            return compact('visitUser', 'orderUser', 'orderPrice', 'payOrderUser', 'payOrderPrice', 'payOrderRate', 'userRate', 'orderRate');
        }, 2000 + random_int(600, 1200));

        return app('json')->success($res);
    }

    /**
     * 墨西哥日期转中国时间字符串
     * @param string $mxDate
     * @param bool $isStart
     * @return string
     */
    private function mxToChina(string $mxDate, bool $isStart): string
    {
        $mxTz = new DateTimeZone('America/Mexico_City');
        $chinaTz = new DateTimeZone('Asia/Shanghai');
        $mxDateTime = new DateTime($mxDate . ($isStart ? ' 00:00:00' : ' 23:59:59'), $mxTz);
        $mxDateTime->setTimezone($chinaTz);
        return $mxDateTime->format('Y-m-d H:i:s');
    }

    /**
     * @param StoreOrderRepository $repository
     * @return mixed
     * @author xaboy
     * @day 2020/6/25
     */
    public function userRate(StoreOrderRepository $repository, UserRepository $userRepository)
    {
        $date = $this->request->param('date') ?: 'today';
        $times = $this->request->param(['startTime','endTime']);
        if(isset($times['startTime']) && $times['startTime']){
            $date = 'times';
            $uids = $repository->orderUserGroup($date, 2, $this->merId,$times)->toArray();
        }else{
            $uids = $repository->orderUserGroup($date, 2, $this->merId)->toArray();
        }

        $userPayCount = $userRepository->idsByPayCount(array_column($uids, 'uid'));
        $user = count($uids);
        $oldUser = 0;
        $totalPrice = 0;
        $oldTotalPrice = 0;
        foreach ($uids as $uid) {
            $totalPrice = bcadd($uid['pay_price'], $totalPrice, 2);
            if (($userPayCount[$uid['uid']] ?? 0) > $uid['total']) {
                $oldUser++;
                $oldTotalPrice = bcadd($uid['pay_price'], $oldTotalPrice, 2);
            }
        }
        $newTotalPrice = bcsub($totalPrice, $oldTotalPrice, 2);
        //$newUser = $user - $oldUser;
        $newUser = $userRepository->countTodayUsers($date);
        $res = compact('newTotalPrice', 'newUser', 'oldTotalPrice', 'oldUser', 'totalPrice', 'user');
        return app('json')->success($res);
        $res = Cache::store('file')->remember(self::class . '@userRate' . $this->merId . $date, function () use ($userRepository, $repository, $date) {
            $uids = $repository->orderUserGroup($date, 1, $this->merId)->toArray();
            $userPayCount = $userRepository->idsByPayCount(array_column($uids, 'uid'));
            $user = count($uids);
            $oldUser = 0;
            $totalPrice = 0;
            $oldTotalPrice = 0;
            foreach ($uids as $uid) {
                $totalPrice = bcadd($uid['pay_price'], $totalPrice, 2);
                if (($userPayCount[$uid['uid']] ?? 0) > $uid['total']) {
                    $oldUser++;
                    $oldTotalPrice = bcadd($uid['pay_price'], $oldTotalPrice, 2);
                }
            }
            $newTotalPrice = bcsub($totalPrice, $oldTotalPrice, 2);
            $newUser = $user - $oldUser;
            return compact('newTotalPrice', 'newUser', 'oldTotalPrice', 'oldUser', 'totalPrice', 'user');
        }, 2000 + random_int(600, 1200));

        return app('json')->success($res);
    }

    /**
     * @param StoreOrderProductRepository $repository
     * @return mixed
     * @author xaboy
     * @day 2020/6/25
     */
    public function product(StoreOrderProductRepository $repository)
    {
        $date = $this->request->param('date', 'today') ?: 'today';

        $res = Cache::store('file')->remember(self::class . '@product' . $this->merId . $date, function () use ($repository, $date) {
            return $repository->orderProductGroup($date, $this->merId)->toArray();
        }, 2000 + random_int(600, 1200));
        return app('json')->success($res);
    }

    public function productVisit(UserVisitRepository $repository)
    {
        $date = $this->request->param('date', 'today') ?: 'today';

        $res = Cache::store('file')->remember(self::class . '@productVisit' . $this->merId . $date, function () use ($repository, $date) {
            return $repository->dateVisitProductNum($date, $this->merId);
        }, 2000 + random_int(600, 1200));
        return app('json')->success($res);
    }

    /**
     * @param ProductRepository $repository
     * @return mixed
     * @author xaboy
     * @day 2020/6/25
     */
    public function productCart(ProductRepository $repository)
    {
        $date = $this->request->param('date', 'today') ?: 'today';

        $res = Cache::store('file')->remember(self::class . '@productCart' . $this->merId . $date, function () use ($repository, $date) {
            return $repository->cartProductGroup($date, $this->merId);
        }, 2000 + random_int(600, 1200));
        return app('json')->success($res);
    }

    public function uploadCertificate()
    {
        $file = $this->request->file('file');
        if (!$file)
            return app('json')->fail('请上传证书');
        validate(["file|图片" => [
            'fileSize' => config('upload.filesize'),
            'fileExt' => 'jpg,jpeg,png,bmp',
            'fileMime' => 'image/jpeg,image/png',
        ]])->check(['file' => $file]);
        $type = systemConfig('upload_type');
        if($type == 5){
            $upload = UploadService::create(1);
            $data = $upload->to('attach')->move('file');
            if ($data === false) {
                return app('json')->fail($upload->getError());
            }
            $res = $upload->getUploadInfo();
            $res['dir'] = tidy_url($res['dir']);
            $path = app()->getRootPath().'public'.str_replace('https://admin.leiej.com','',$res['dir']);

            $data = systemConfig(['r2_account_id', 'r2_bucket_name', 'r2_access_key_id', 'r2_secret_access_key','r2_domain']);
            $config = [
                'accountId' => $data['r2_account_id'],
                'accessKeyId' => $data['r2_access_key_id'],
                'secretAccessKey' => $data['r2_secret_access_key'],
                'bucketName' => $data['r2_bucket_name'],
                'domain' => $data['r2_domain']
            ];
            $upload = new Cloudflare($config);
            $_name = '.'.$file->getOriginalExtension();
            $file_name = uniqid() . '_' . str_replace($_name,'',$file->getOriginalName()) . $_name;
            $objectKey = $data['r2_bucket_name'].'/' . $file_name;
            $result = $upload->uploadWithPresignedUrl($objectKey, $path);
            $res['dir'] = $result['url'];
            $res['path'] = $path;
        }else{
            $upload = UploadService::create($type);
            $data = $upload->to('attach')->move('file');
            if ($data === false) {
                return app('json')->fail($upload->getError());
            }
            $res = $upload->getUploadInfo();
            $res['dir'] = tidy_url($res['dir']);
            $res['path'] = public_path() . $upload->getFileInfo()->filePath;
        }

        app()->make(ImageWaterMarkService::class)->run($res['path']);
        return app('json')->success(['src' => $res['dir']]);
    }

    public function uploadVideo()
    {
        $file = $this->request->file('file');
        if (!$file)
            return app('json')->fail('请上传视频');
        validate(["file|视频" => [
            'fileSize' => config('upload.filesize'),
            'fileExt' => 'mp4',
            'fileMime' => 'video/mp4',
        ]])->check(['file' => $file]);
        $type = systemConfig('upload_type');
        if($type == 5){
            $upload = UploadService::create(1);
            $data = $upload->to('media')->validate([])->move('file');
            if ($data === false) {
                return app('json')->fail($upload->getError());
            }
            $res = $upload->getUploadInfo();
            $res['dir'] = tidy_url($res['dir']);

            $path = app()->getRootPath().'public'.str_replace('https://admin.leiej.com','',$res['dir']);

            $data = systemConfig(['r2_account_id', 'r2_bucket_name', 'r2_access_key_id', 'r2_secret_access_key','r2_domain']);
            $config = [
                'accountId' => $data['r2_account_id'],
                'accessKeyId' => $data['r2_access_key_id'],
                'secretAccessKey' => $data['r2_secret_access_key'],
                'bucketName' => $data['r2_bucket_name'],
                'domain' => $data['r2_domain']
            ];
            $upload = new Cloudflare($config);
            $_name = '.'.$file->getOriginalExtension();
            $file_name = uniqid() . '_' . str_replace($_name,'',$file->getOriginalName()) . $_name;
            $objectKey = $data['r2_bucket_name'].'/' . $file_name;
            $result = $upload->uploadWithPresignedUrl($objectKey, $path);
            unlink($path);
            $url = $result['url'];
        }else{
            $upload = UploadService::create($type);
            $data = $upload->to('media')->validate([])->move('file');
            if ($data === false) {
                return app('json')->fail($upload->getError());
            }
            $url = tidy_url($upload->getFileInfo()->filePath);
        }

        return app('json')->success(['src' => $url]);
    }
}
