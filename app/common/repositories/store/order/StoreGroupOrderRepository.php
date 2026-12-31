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


namespace app\common\repositories\store\order;


use app\common\dao\store\order\StoreGroupOrderDao;
use app\common\model\store\order\StoreOrder;
use app\common\model\store\order\StoreOrderOffline;
use app\common\repositories\BaseRepository;
use app\common\repositories\store\coupon\StoreCouponUserRepository;
use app\common\repositories\user\UserBillRepository;
use app\common\repositories\user\UserRepository;
use crmeb\jobs\CancelGroupOrderJob;
use crmeb\services\YunxinSmsService;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\Log;
use think\facade\Queue;
use think\model\Relation;

/**
 * Class StoreGroupOrderRepository
 * @package app\common\repositories\store\order
 * @author xaboy
 * @day 2020/6/8
 * @mixin StoreGroupOrderDao
 */
class StoreGroupOrderRepository extends BaseRepository
{
    /**
     * StoreGroupOrderRepository constructor.
     * @param StoreGroupOrderDao $dao
     */
    public function __construct(StoreGroupOrderDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * @param array $where
     * @param $page
     * @param $limit
     * @return array
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     * @author xaboy
     * @day 2020/6/10
     */
    public function getList(array $where, $page, $limit)
    {
        $query = $this->search($where);
        $count = $query->count();

        $list = $query->with(['orderList' => function (Relation $query) {
            $query->field('order_id,group_order_id,activity_type,pay_price')
                ->with(['orderProduct', 'presellOrder']);
        }])->page($page, $limit)
            ->order('create_time DESC')
            ->select()
            ->each(function ($item){
                $order_id = StoreOrder::where('group_order_id',$item->group_order_id)->value('order_id');
                if ($item->pay_type == 9){
                    $item->storeOrderOffline = StoreOrderOffline::where('order_id',$order_id)->find();
                }
            });
        return compact('count', 'list');
    }

    /**
     * @param $uid
     * @param $id
     * @return array|\think\Model|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     * @author xaboy
     * @day 2020/6/10
     */
    public function detail($uid, $id, $flag = true,$paid = 0)
    {
        $lang = get_multi_lang();
        $res = $this->search(['paid' => $paid]) //, 'uid' => $uid
            ->where('group_order_id', $id)
            ->with(['orderList' => function (Relation $query) use ($flag,$lang) {
                $query->when($flag, function ($query) {
                    $query->field('order_id,group_order_id,mer_id,order_sn,activity_type,pay_price,deposit_price,deposit_point,order_class');
                })->with(['merchant' => function ($query) use ($flag,$lang) {
                    if (strcmp($lang,'chinese') != 0)
                        $flag && $query->field("mer_id,mer_name_$lang as mer_name");
                    else
                        $flag && $query->field('mer_id,mer_name');
                }, 'orderProduct', 'presellOrder']);
            }])->find();

        if (isset($res->pay_type) && $res->pay_type == 9){
            $order_id = StoreOrder::where('group_order_id',$res->group_order_id)->value('order_id');
            $res->storeOrderOffline = StoreOrderOffline::where('order_id',$order_id)->find();
        }
        return $res;
    }


    public function status($uid, $id)
    {
        return $this->search(['uid' => $uid])->where('group_order_id', $id)->append(['give_coupon'])->find();
    }

    /**
     * @param $id
     * @return array|\think\Model|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     * @author xaboy
     * @day 2020/6/10
     */
    public function getCancelDetail($id)
    {
        return $this->search(['paid' => 0, 'is_del' => 1])->where('group_order_id', $id)->with(['orderList.orderProduct'])->find();
    }

    public function getOne($id)
    {
        return $this->get($id);
        return $this->where('group_order_id', $id)->find();
    }

    /**
     * @param $id
     * @param null $uid
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     * @author xaboy
     * @day 2020/6/10
     */
    public function cancel($id, $uid = null)
    {
        $groupOrder = $this->search(['paid' => 0, 'uid' => $uid ?? ''])
            ->where('group_order_id', $id)
            ->with(['orderList'])
            ->find();

        if (!$groupOrder)
            throw new ValidateException('订单不存在');
        if ($groupOrder['paid'] != 0)
            throw new ValidateException('订单状态错误,无法删除');
        //TODO 关闭订单
        Db::transaction(function () use ($groupOrder, $id, $uid) {
            $groupOrder->is_del = 1;
            $orderStatus = [];

            //退回积分
            if ($groupOrder->integral > 0) {
                $make = app()->make(UserRepository::class);
                $make->update($groupOrder->uid, ['integral' => Db::raw('integral+' . $groupOrder->integral)]);
                app()->make(UserBillRepository::class)->incBill($groupOrder->uid, 'integral', 'cancel', [
                    'link_id' => $groupOrder['group_order_id'],
                    'status' => 1,
                    'title' => '退回积分',
                    'number' => $groupOrder['integral'],
                    'mark' => '订单自动关闭,退回' . intval($groupOrder->integral) . '积分',
                    'balance' => $make->get($groupOrder->uid)->integral
                ]);
            }

            foreach ($groupOrder->orderList as $order) {
                if ($order->activity_type == 3 && $order->presellOrder) {
                    $order->presellOrder->status = 0;
                    $order->presellOrder->save();
                }
                //YunxinSmsService::sendMessage('CANCEL_ORDER',$id);
                $order->is_del = 1;
                $order->save();
                $orderStatus[] = [
                    'order_id' => $order->order_id,
                    'change_type' => 'cancel',
                    'change_message' => '取消订单' . ($uid ? '' : '[自动]')
                ];
            }
            $groupOrder->save();
            app()->make(StoreOrderStatusRepository::class)->insertAll($orderStatus);
        });
        Queue::push(CancelGroupOrderJob::class, $id);
    }

    public function getDetail($id)
    {
        $flag = true;
        $lang = 'spanish';
        $res = $this->search([])
            ->where('group_order_id', $id)
            ->with(['orderList' => function (Relation $query) use ($flag,$lang) {
                $query->when($flag, function ($query) {
                    $query->field('order_id,group_order_id,mer_id,order_sn,activity_type,pay_price,deposit_price,deposit_point,order_class');
                })->with(['merchant' => function ($query) use ($flag,$lang) {
                    if (strcmp($lang,'chinese') != 0)
                        $flag && $query->field("mer_id,mer_name_$lang as mer_name");
                    else
                        $flag && $query->field('mer_id,mer_name');
                }, 'orderProduct', 'presellOrder']);
            }])->find();
        return $res;
    }
}
