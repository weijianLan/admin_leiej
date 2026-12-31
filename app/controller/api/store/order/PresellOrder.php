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


use app\common\repositories\store\order\PresellOrderRepository;
use app\common\repositories\store\order\StoreOrderRepository;
use crmeb\basic\BaseController;
use think\App;
use think\exception\ValidateException;

class PresellOrder extends BaseController
{
    protected $repository;

    public function __construct(App $app, PresellOrderRepository $repository)
    {
        parent::__construct($app);
        $this->repository = $repository;
    }

    public function pay($id)
    {
        $type = $this->request->param('type');
        if (!in_array($type, StoreOrderRepository::PAY_TYPE))
            return app('json')->fail(lang('Please_select_the_correct_method_of_payment'));

        $order = $this->repository->userOrder($this->request->uid(), intval($id));
        if (!$order)
            throw new ValidateException(lang('Orders_don_t_exist'));
        if ($order->paid)
            throw new ValidateException(lang('have_paid'));
        if (!$order->status)
            throw new ValidateException(lang('The_order_has_expired'));
        if (strtotime($order->final_start_time) > time())
            throw new ValidateException(lang('The_balance_payment_is_not_due'));
        if (strtotime($order->final_end_time) < time())
            throw new ValidateException(lang('The_balance_payment_is_overdue'));

        $order->pay_type = array_search($type, StoreOrderRepository::PAY_TYPE);
        $order->save();

        if ($order['pay_price'] == 0) {
            $this->repository->paySuccess($order);
            return app('json')->status('success', lang('payment_success'), ['order_id' => $order['presell_order_id']]);
        }

        try {
            return $this->repository->pay($type, $this->request->userInfo(), $order, $this->request->param('return_url'), $this->request->isApp());
        } catch (\Exception $e) {
            return app('json')->status('error', $e->getMessage(), ['order_id' => $order->presell_order_id]);
        }
    }
}
