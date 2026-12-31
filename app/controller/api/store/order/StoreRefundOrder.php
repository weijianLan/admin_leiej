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


namespace app\controller\api\store\order;


use app\common\dao\store\order\StoreCartDao;
use app\common\dao\store\order\StoreOrderProductDao;
use app\common\repositories\user\UserBillRepository;
use app\common\repositories\user\UserRepository;
use crmeb\basic\BaseController;
use app\common\repositories\store\order\StoreOrderProductRepository;
use app\common\repositories\store\order\StoreOrderRepository;
use app\common\repositories\store\order\StoreRefundOrderRepository;
use app\common\repositories\store\shipping\ExpressRepository;
use app\validate\api\BackGoodsValidate;
use app\validate\api\StoreRefundOrderValidate;
use crmeb\jobs\SendSmsJob;
use crmeb\jobs\SendTemplateMessageJob;
use crmeb\services\MercadoService;
use crmeb\services\PayPalService;
use crmeb\services\SwooleTaskService;
use crmeb\services\YunxinSmsService;
use think\App;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\Queue;
use function GuzzleHttp\Psr7\str;

/**
 * Class StoreRefundOrder
 * @package app\controller\api\store\order
 * @author xaboy
 * @day 2020/6/12
 */
class StoreRefundOrder extends BaseController
{
    /**
     * @var StoreRefundOrderRepository
     */
    protected $repository;

    /**
     * StoreRefundOrder constructor.
     * @param App $app
     * @param StoreRefundOrderRepository $repository
     */
    public function __construct(App $app, StoreRefundOrderRepository $repository)
    {
        parent::__construct($app);
        $this->repository = $repository;
    }

    /**
     * @param $id
     * @param StoreOrderRepository $orderRepository
     * @return mixed
     * @author xaboy
     * @day 2020/6/12
     */
    public function batchProduct($id, StoreOrderRepository $orderRepository)
    {
        return app('json')->success($orderRepository->refundProduct($id, $this->request->uid()));
    }

    /**
     * @param $id
     * @param StoreOrderProductRepository $orderProductRepository
     * @param StoreOrderRepository $storeOrderRepository
     * @return \think\response\Json
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     * @author xaboy
     * @day 2020/9/2
     */
    public function product($id, StoreOrderProductRepository $orderProductRepository, StoreOrderRepository $storeOrderRepository)
    {
        $_id = (string)$this->request->param('ids', '');
        $ids = explode(',', $_id);
        if (!$_id || !count($ids))
            return app('json')->fail(lang('Please_select_a_refund_item'));
        $uid = $this->request->uid();
        $order = $storeOrderRepository->userOrder(intval($id), $uid);
        if (!$order)
            return app('json')->fail(lang('Wrong_order_status'));
//        if (!$order->refund_status)
//            return app('json')->fail(lang('The_order_has_expired'));
        if ($order->status < 0) return app('json')->fail(lang('Order_refunded'));
        if ($order->status == 10) return app('json')->fail(lang('Orders_do_not_support_refunds'));
        $product = $orderProductRepository->userRefundProducts($ids, $uid, intval($id));
        if (!$product)
            return app('json')->fail(lang('Goods_don_t_exist'));
        if (count($product) != count($ids))
            return app('json')->fail(lang('Please_select_the_correct_refund_item'));
        $total_refund_price = $this->repository->getRefundTotalPrice($product);
        $postage_price = !$order->status ? floatval($order->pay_postage) : 0;
        $status = $order->status;
        $activity_type = $order->activity_type;
        return app('json')->success(compact('activity_type', 'total_refund_price', 'product', 'postage_price', 'status'));
    }

    /**
     * 退款申请
     * @param $id
     * @param StoreRefundOrderValidate $validate
     * @param StoreOrderRepository $orderRepository
     * @return mixed
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     * @author xaboy
     * @day 2020/6/12
     */
    public function refund($id, StoreRefundOrderValidate $validate, StoreOrderRepository $orderRepository)
    {
        $data = $this->request->params(['refund_message', 'mark','pics','refund_type','bank_name','bank_account','account_key','account_name']);
        //$validate->check($data);
        //$ids = explode(',', $data['ids']);
        //$type = $data['type'];
        //$num = $data['num'];
        //unset($data['num'], $data['ids'], $data['type']);
//        if ($type == 1 && count($ids) > 1)
//            return app('json')->fail(lang('Please_select_the_correct_refund_item'));
        $uid = $this->request->uid();
        $order = $orderRepository->getOrderOne((int)$id);
        if (!$order) return app('json')->fail(lang('Order_status_error'));
        $pids = explode(',',$order->cart_id);
        $products = app()->make(StoreOrderProductDao::class)->userCartidGetRefundProducts($pids,$order->uid,$order->order_id);
        $ids = [];
        foreach ($products as $v){
            $ids[] = $v['order_product_id'];
        }
//        if (!$order->refund_status)
//            return app('json')->fail(lang('The_order_has_expired'));
        if ($order->status < 0 || $order->status == 14) return app('json')->fail(lang('Order_refunded'));
        if ($order->status == 10) return app('json')->fail(lang('Orders_do_not_support_refunds'));
        $data['refund_price'] = $order->deposit_price;
        if($order->status == 0) $data['status'] = 4;
        /*
        if ($type == 1) {
            $refund = $this->repository->refund($order, (int)$ids[0], $num, $uid, $data);
        } else {
            $refund = $this->repository->refunds($order, $ids, $uid, $data);
        }
        */
        $refund = $this->repository->refunds($order, $ids, $uid, $data);
        $refund_order_id = $refund->refund_order_id;
        $pay_time = strtotime($order->pay_time);
        $now = strtotime(date('Y-m-d H:i:s'));

        $updStatus = [
            'refund_cause'  => $data['refund_message'],
            'refund_type'   => 1,
            'apply_refund_time' => date("Y-m-d H:i:s"),
        ];
        if($order->status == 0){
            $updStatus['status'] = 14;
            $updStatus['refund_before_status'] = $order->status;
        }
        $storeRefund = app()->make(StoreRefundOrderRepository::class);
        $storeRefund->updRefundStatus($refund_order_id,0);
        app()->make(StoreOrderRepository::class)->editStatus($id, $updStatus);

        if(($now - $pay_time) < (3600 * 24)){
            $success = false;
            //24小时内
            switch ($order->pay_type){
                case 0:
                    $success = true;
                    break;
                case 7:
                    //PayPal
                    //PayPalService::create()->returnMoney($order->payment_id, $order->deposit_price);
                    $success = true;
                    break;
                case 8:
                    //mercado
                    //MercadoService::cancel($order->payment_id, $order->deposit_price);
                    $success = true;
                    break;
                case 9:
                    //线下支付
                    $updStatus = [
                        'refund_cause'  => $data['refund_message'],
                        'refund_type'   => 1,
                        'apply_refund_time' => date("Y-m-d H:i:s"),
                    ];
                    $storeRefund = app()->make(StoreRefundOrderRepository::class);
                    $storeRefund->updRefundStatus($refund_order_id,0);
                    app()->make(StoreOrderRepository::class)->editStatus($id, $updStatus);
                    break;
                default:
                    $success = false;
            }
            if($success){
                //金额已退
                $storeRefund = app()->make(StoreRefundOrderRepository::class);
                $storeRefund->adminRefund($refund_order_id,null);
                $updStatus = [
                    'status'    => -1,
                    'refund_cause'  => $data['refund_message'],
                    'refund_type'   => 1,
                    'apply_refund_time' => date("Y-m-d H:i:s"),
                    'refund_time'   => date("Y-m-d H:i:s"),
                    'refund_return' => "金额返回原账号",
                    'refund_return_english' => 'The amount will be returned to the original account',
                    'refund_return_spanish' => 'El importe se devuelve al número de cuenta original',
                ];
                //退还积分
                $storeRefundOrder = app()->make(StoreRefundOrderRepository::class);
                $_refund_price = $storeRefundOrder->checkRefundPrice($refund_order_id);
                $ref = $storeRefundOrder->doRefundPrice($refund_order_id,$_refund_price);
                $storeRefundOrder->refundAfter($ref);
                app()->make(StoreOrderRepository::class)->editStatus($id, $updStatus);
                $tempData = ['tempCode' => 'ORDER_REFUND_NOTICE', 'id' => $id];
                Queue::push(SendTemplateMessageJob::class, $tempData);
//                Queue::push(SendSmsJob::class, [
//                    'tempId' => 'REFUND_SUCCESS_CODE',
//                    'id' => $id
//                ]);
            }

        }else{
            //超过48小时  平台审核
            $updStatus = [
                'refund_cause'  => $data['refund_message'],
                'refund_type'   => 1,
                'apply_refund_time' => date("Y-m-d H:i:s"),
            ];
            $storeRefund = app()->make(StoreRefundOrderRepository::class);
            $storeRefund->updRefundStatus($refund_order_id,0);
            app()->make(StoreOrderRepository::class)->editStatus($id, $updStatus);
        }
        return app('json')->success(lang('Application_for_refund_successful'), ['refund_order_id' => $refund_order_id]);
    }

    /**
     * @return mixed
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     * @author xaboy
     * @day 2020/6/12
     */
    public function lst()
    {
        $type = $this->request->param('type');
        [$page, $limit] = $this->getPage();
        return app('json')->success($this->repository->userList([
            'type' => $type,
            'uid' => $this->request->uid(),
            'is_del' => 0,
        ], $page, $limit));
    }

    /**
     * @param $id
     * @return mixed
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     * @author xaboy
     * @day 2020/6/12
     */
    public function detail($id)
    {
        $refund = $this->repository->userDetail(intval($id), $this->request->uid());
        if (!$refund)
            return app('json')->fail(lang('Order_does_not_exist'));
        return app('json')->success($refund->toArray());
    }

    /**
     * @param $id
     * @return mixed
     * @throws \think\db\exception\DbException
     * @author xaboy
     * @day 2020/6/12
     */
    public function del($id)
    {
        $this->repository->userDel(intval($id), $this->request->uid());
        return app('json')->success(lang('successfully_delete'));
    }

    public function back_goods($id, BackGoodsValidate $validate, ExpressRepository $expressRepository)
    {
        $data = $this->request->params(['delivery_type', 'delivery_id', 'delivery_phone', 'delivery_mark', 'delivery_pics']);
        //$validate->check($data);  
//        if (!$expressRepository->merFieldExists('name', $data['delivery_type'], null, null, true))
//            return app('json')->fail(lang('The Courier company is not supported'));
        $this->repository->backGoods($this->request->uid(), $id, $data);
        return app('json')->success('success');
    }

    public function express($id)
    {
        if (!$refund = $this->repository->getWhere(['status' => 2, 'refund_order_id' => $id, 'uid' => $this->request->uid()]))
            return app('json')->fail(lang('Orders_don_t_exist'));
        $express = $this->repository->express($id);
        return app('json')->success(compact('refund', 'express'));
    }

}
