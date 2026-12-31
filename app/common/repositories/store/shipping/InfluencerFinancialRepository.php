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

use app\common\model\store\shipping\Influencer;
use app\common\model\store\shipping\InfluencerFinancial;
use app\common\repositories\BaseRepository;
use app\common\dao\store\shipping\InfluencerFinancialDao as dao;
use think\db\exception\DbException as DbExceptionAlias;
use think\exception\ValidateException;
use think\facade\Config;
use think\facade\Db;
use DateTimeImmutable;
use DateTimeZone;


/**
 * Class InfluencerFinancialRepository
 * @package app\common\repositories\store\shipping
 */
class InfluencerFinancialRepository extends BaseRepository
{

    /**
     * InfluencerRepository constructor.
     * @param dao $dao
     */
    public function __construct(dao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * @param array $where
     * @param int $page
     * @param int $limit
     * @return array
     * @author Blue
     * @day  2026/8/27
     */
    public function search(array $where,int $page, int $limit)
    {
        $query = $this->dao->search($where);
        $query = $query->alias('f')
            ->field("f.*, i.name")
            ->leftJoin('influencer i', 'i.influencer_id = f.influencer_id');
        $count = $query->count();
        $list = $query->page($page, $limit)
            ->select();
        foreach ($list as $k=>$v){
            $list[$k]['influencer_account'] = json_decode($v['influencer_account'],true);
            $list[$k]['image'] = explode(',',$v['image']);
        }
        return compact('count', 'list');
    }

    public function pendingAmount(int $influencerId): float
    {
        return (float)InfluencerFinancial::getDB()
            ->where('influencer_id', $influencerId)
            ->whereIn('status', [0, 1])
            ->where('financial_status', 0)
            ->sum('money');
    }

    public function paidAmount(int $influencerId): float
    {
        return (float)InfluencerFinancial::getDB()
            ->where('influencer_id', $influencerId)
            ->where('status', 1)
            ->where('financial_status', 1)
            ->sum('money');
    }

    public function pendingPaymentAmount(int $influencerId): float
    {
        return (float)InfluencerFinancial::getDB()
            ->where('influencer_id', $influencerId)
            ->where('status', 1)
            ->where('financial_status', 0)
            ->sum('money');
    }

    public function createWithdrawal(int $influencerId, array $data)
    {
        return Db::transaction(function () use ($influencerId, $data) {
            $influencer = Influencer::getDB()
                ->where('influencer_id', $influencerId)
                ->lock(true)
                ->find();
            if (!$influencer) {
                throw new ValidateException(lang('The_user_does_not_exist'));
            }

            $money = (float)$data['money'];
            if ($money < 1000) {
                $mexicoTimezone = new DateTimeZone('America/Mexico_City');
                $databaseTimezone = new DateTimeZone((string)Config::get('app.default_timezone', 'Asia/Shanghai'));
                $localWeekStart = (new DateTimeImmutable('now', $mexicoTimezone))
                    ->modify('monday this week')
                    ->setTime(0, 0);
                $weekStart = $localWeekStart
                    ->setTimezone($databaseTimezone)
                    ->format('Y-m-d H:i:s');
                $weekEnd = $localWeekStart
                    ->modify('+1 week')
                    ->setTimezone($databaseTimezone)
                    ->format('Y-m-d H:i:s');
                $smallWithdrawalExists = InfluencerFinancial::getDB()
                    ->where('influencer_id', $influencerId)
                    ->where('money', '<', 1000)
                    ->where('status', '<>', -1)
                    ->where('create_time', '>=', $weekStart)
                    ->where('create_time', '<', $weekEnd)
                    ->count() > 0;
                if ($smallWithdrawalExists) {
                    throw new ValidateException('小于1000的提现每周只能申请一次（墨西哥城时间）');
                }
            }

            $reserved = max(
                (float)$influencer['congelation'],
                $this->pendingAmount($influencerId)
            );
            $available = max(0, (float)$influencer['balance'] - $reserved);
            if ($money > $available) {
                throw new ValidateException(lang('Insufficient_amount'));
            }

            Influencer::getDB()
                ->where('influencer_id', $influencerId)
                ->update(['congelation' => $reserved + $money]);
            return $this->dao->create($data);
        });
    }


    /**
     * @param $id
     * @param $data
     * @return int
     * @throws DbExceptionAlias
     * @author Blue
     * @day  2026/8/27
     */
    public function switchStatus($id,$data)
    {
        return Db::transaction(function () use ($id, $data) {
            $financial = InfluencerFinancial::getDB()
                ->where('influencer_financial_id', $id)
                ->lock(true)
                ->find();
            if (!$financial) {
                throw new ValidateException(lang('Data_does_not_exist'));
            }
            if ((int)$financial['financial_status'] === 1) {
                throw new ValidateException('已付款的提现申请不能修改审核状态');
            }

            $currentStatus = (int)$financial['status'];
            $nextStatus = (int)$data['status'];
            if ($currentStatus === -1 && $nextStatus !== -1) {
                throw new ValidateException('已拒绝的提现申请不能重新审核');
            }
            if ($nextStatus === -1 && $currentStatus !== -1) {
                $influencer = Influencer::getDB()
                    ->where('influencer_id', $financial['influencer_id'])
                    ->lock(true)
                    ->find();
                if (!$influencer) {
                    throw new ValidateException(lang('The_user_does_not_exist'));
                }
                $reserved = max(0, (float)$influencer['congelation'] - (float)$financial['money']);
                Influencer::getDB()
                    ->where('influencer_id', $financial['influencer_id'])
                    ->update(['congelation' => $reserved]);
            }

            return $this->dao->update($id,$data);
        });
    }

    /**
     * @param $field
     * @param $value
     * @return bool
     */
    public function fieldExists($field, $value)
    {
        return $this->dao->fieldExists($field, $value);
    }

    public function updateTransfer($id,$data){
        Db::transaction(function () use ($id, $data) {
            $financial = InfluencerFinancial::getDB()
                ->where('influencer_financial_id', $id)
                ->lock(true)
                ->find();
            if (!$financial) {
                throw new ValidateException(lang('Data_does_not_exist'));
            }
            if ((int)$financial['status'] !== 1) {
                throw new ValidateException('提现申请未通过审核');
            }
            if ((int)$financial['financial_status'] === 1) {
                throw new ValidateException('提现申请已付款');
            }

            $bill = app()->make(InfluencerBillRepository::class);
            $info = Influencer::getDB()
                ->where('influencer_id', $financial['influencer_id'])
                ->lock(true)
                ->find();
            $oldBalance = (float)$info['balance'];
            if ((float)$financial['money'] > $oldBalance) {
                throw new ValidateException(lang('Insufficient_amount'));
            }
            $balance = $oldBalance - (float)$financial['money'];
            $congelation = max(0, (float)$info['congelation'] - (float)$financial['money']);
            $insert = [
                'influencer_id' => $financial['influencer_id'],
                'type'  => 2,
                'amount' => $financial['money'],
                'balance' => round($balance,2),
                'link_id'   => ''
            ];
            $bill->create($insert);
            Influencer::getDB()
                ->where('influencer_id', $financial['influencer_id'])
                ->update(['balance'=>$balance,'congelation'=>$congelation]);
            $this->dao->update($id, $data);
        });
    }
}
