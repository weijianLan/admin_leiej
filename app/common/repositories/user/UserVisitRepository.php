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


namespace app\common\repositories\user;


use app\common\dao\user\UserVisitDao;
use app\common\repositories\BaseRepository;
use app\common\repositories\store\IntegralRepository;

/**
 * Class UserVisitRepository
 * @package app\common\repositories\user
 * @author xaboy
 * @day 2020/5/27
 * @mixin UserVisitDao
 */
class UserVisitRepository extends BaseRepository
{
    /**
     * @var UserVisitDao
     */
    protected $dao;

    /**
     * UserVisitRepository constructor.
     * @param UserVisitDao $dao
     */
    public function __construct(UserVisitDao $dao)
    {
        $this->dao = $dao;
    }

    public function getRecommend(?int $uid)
    {
        $data = $this->dao->search(['uid' => $uid, 'type' => 'product'])->with(['product' => function ($query) {
            $query->field('product_id,cate_id');
        }])->limit(7)->select();
        $i = [];
        if (is_array($data)) {
            foreach ($data as $item) {
                $i[] = $item['product']['cate_id'];
            }
        }
        return $i;
    }

    public function getHistory($uid,$page, $limit)
    {
        $query = $this->dao->search(['uid' => $uid, 'type' => 'product']);
        $query->with(['product'=>function($query){
            $query->field('product_id,image,store_name,slider_image,price,is_show,status,sales');
        }]);
        $count = $query->count();
        $list = $query->page($page,$limit)->select();
        return compact('count','list');
    }

    public function getSearchLog(array $where, $page, $limit)
    {
        $query = $this->dao->search($where);
        $query->with(['user' => function ($query) {
            $query->field('uid,nickname,avatar,user_type');
        }]);
        $count = $query->count();
        $list = $query->page($page, $limit)->order('create_time DESC')->select();
        return compact('count', 'list');
    }

    public function getVisit($uid,$page, $limit)
    {
        $query = $this->dao->search(['uid' => $uid]);
        $count = $query->count();
        $list = $query->page($page,$limit)->select();
        return compact('count','list');
    }

    public function integralInfo(UserBillRepository $make)
    {
        if (!systemConfig('integral_status')) {
            return app('json')->fail(lang('The_integral_function_is_disabled'));
        }

        $integral = $this->user->integral;
        $lockIntegral = $make->lockIntegral($this->user->uid);
        $deductionIntegral = $make->deductionIntegral($this->user->uid);
        $totalGainIntegral = $make->totalGainIntegral($this->user->uid);
        $make1 = app()->make(IntegralRepository::class);
        $nextClearDay = $make1->getTimeoutDay();
        $status = $nextClearDay < strtotime('+20 day');
        $invalidDay = $make1->getInvalidDay();
        if ($status && $integral > 0 && $invalidDay) {
            $validIntegral = $make->validIntegral($this->user->uid, date('Y-m-d H:i:s', $invalidDay), date('Y-m-d H:i:s', $nextClearDay));
            if ($integral > $validIntegral) {
                $nextClearIntegral = (int)bcsub($integral, $validIntegral, 0);
            } else {
                $nextClearIntegral = 0;
            }
        } else {
            $nextClearIntegral = 0;
        }
        $nextClearDay = date('m月d日', $nextClearDay);
        $clear = compact('nextClearDay', 'status', 'nextClearIntegral');

        return app('json')->success(compact('integral', 'lockIntegral', 'deductionIntegral', 'totalGainIntegral', 'clear'));
    }

    public function getLast($uid)
    {
        return $this->dao->getLast($uid);
    }

    public function getFirst($uid)
    {
        return $this->dao->getFirst($uid);
    }

    public function getLastProduct($uid)
    {
        return $this->dao->getLastProduct($uid);
    }

    public function getVisitCount($uid)
    {
        $query = $this->dao->search(['uid' => $uid]);
        return $query->count();
    }

    public function getPayCount($uid)
    {
        $query = $this->dao->search(['uid' => $uid,'keyword'=>'支付']);
        return $query->count();
    }

    public function getVisitTimes($uid)
    {
        $query = $this->dao->search(['uid' => $uid]);
        $list = $query->select();
        $time_list = [];
        foreach ($list as $k=>$v){
            $date = date("Y-m-d",strtotime($v['create_time']));
            $time_list[$date][] = strtotime($v['create_time']);
        }
        $time = 0;
        foreach ($time_list as $k=>$v){
            $time += ($v[0] - $v[count($v)-1]);
        }
        if ($time < 60) {
            // 小于60秒：直接显示秒数
            return "{$time}秒";
        }
        $hours = floor($time / 3600);
        $minutes = floor(($time % 3600) / 60);
        $seconds = $time % 60;

        if ($hours > 0) {
            // 超过1小时：显示完整格式（小时、分钟、秒）
            return sprintf("%d小时%02d分%02d秒", $hours, $minutes, $seconds);
        } else {
            // 不到1小时：只显示分钟和秒
            return sprintf("%d分%02d秒", $minutes, $seconds);
        }

    }

    public function getInfluencerCount($where)
    {
        $query = $this->dao->search($where);
        $query->field("count(user_visit_id) as visitCount,COUNT(DISTINCT uid) as onclickCount");

        return $query->find();
    }

    public function likeContent($uid)
    {
        $visit = $this->dao->searchContent($uid);
        if(!$visit){
            $visit = $this->dao->searchContent(0);
        }
        $platform = [
            'TikTok' => 'TikTok',
            'Facebook' => 'Facebook',
            'Twitter' => 'Twitter',
            'Pinterest' => 'Pinterest',
            'Youtube' => 'Youtube',
            'Instagram' => 'Instagram',
        ];
        $content = $visit['content'];
        $matched = 0; // 默认0表示无匹配
        foreach ($platform as $index => $keyword) {
            if (stripos($content, $keyword) !== false) { // 不区分大小写
                $matched = $index;
                break;
            }
        }
        return $matched;
    }
}
