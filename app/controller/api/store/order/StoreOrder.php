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


use app\common\model\store\order\StoreOrderOffline;
use app\common\model\store\shipping\Express;
use app\common\repositories\store\product\ProductRepository;
use app\common\repositories\user\UserRepository;
use app\common\repositories\user\UserVisitRepository;
use app\controller\api\Common;
use app\validate\api\UserReceiptValidate;
use crmeb\basic\BaseController;
use app\common\repositories\store\order\StoreCartRepository;
use app\common\repositories\store\order\StoreGroupOrderRepository;
use app\common\repositories\store\order\StoreOrderRepository;
use crmeb\services\ExpressService;
use crmeb\services\MercadoService;
use crmeb\services\PayPalService;
use crmeb\services\YunxinSmsService;
use Swoole\Coroutine\Redis;
use think\App;
use think\exception\ValidateException;

/**
 * Class StoreOrder
 * @package app\controller\api\store\order
 * @author xaboy
 * @day 2020/6/10
 */
class StoreOrder extends BaseController
{
    /**
     * @var StoreOrderRepository
     */
    protected $repository;

    /**
     * StoreOrder constructor.
     * @param App $app
     * @param StoreOrderRepository $repository
     */
    public function __construct(App $app, StoreOrderRepository $repository)
    {
        parent::__construct($app);
        $this->repository = $repository;
    }

    /**
     * @param StoreCartRepository $cartRepository
     * @return mixed
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     * @author xaboy
     * @day 2020/6/10
     */
    public function checkOrder(StoreCartRepository $cartRepository)
    {
        $cartId = (array)$this->request->param('cart_id', []);
        $addressId = (int)$this->request->param('address_id');
        $uid = $this->request->uid();
        if (!($count = count($cartId)) || $count != count($cartRepository->validIntersection($cartId, $uid)))
            return app('json')->fail(lang('parameter_error'));
        $orderInfo = $this->repository->cartIdByOrderInfo($uid, [], $cartId, $addressId, true);

        return app('json')->success($orderInfo);
    }

    public function v2CheckOrder(StoreCartRepository $cartRepository)
    {
        $cartId = (array)$this->request->param('cart_id', []);
        $addressId = (int)$this->request->param('address_id');
        $expressId = (int)$this->request->param('express_id');
        $couponIds = (array)$this->request->param('use_coupon', []);
        $takes = (array)$this->request->param('takes', []);
        $useIntegral = (bool)$this->request->param('use_integral', false);
        $refCode = trim((string)$this->request->param('ref_code', ''));
        $user = $this->request->userInfo();
        $uid = $user->uid;
        if (!($count = count($cartId)) || $count != count($cartRepository->validIntersection($cartId, $uid)))
            return app('json')->fail(lang('parameter_error'));
        $orderInfo = $this->repository->v2CartIdByOrderInfo($user, $cartId, $takes, $couponIds, $useIntegral, $addressId,false,$expressId,$refCode);

        return app('json')->success($orderInfo);
    }

    public function v2CreateOrder(StoreCartRepository $cartRepository)
    {
        $lang = get_multi_lang();
        $cartId = (array)$this->request->param('cart_id', []);
        //一个订单只能支付一个商品
//        if (count($cartId) > 2) {
//            return app('json')->success(lang('Please_buy_in_batches'));
//        }

        $addressId = (int)$this->request->param('address_id');
        $expressId = (int)$this->request->param('express_id');
        $couponIds = (array)$this->request->param('coupon', []);
        $takes = (array)$this->request->param('takes', []);
        $useIntegral = (bool)$this->request->param('use_integral', false);
        $receipt_data = (array)$this->request->param('receipt_data', []);
        $mark = (array)$this->request->param('mark', []);
        $payType = $this->request->param('pay_type');
        $influencer = $this->request->param('influencer',0);
        $refCode = trim((string)$this->request->param('ref_code', ''));
        $isPc = $payType === 'pc' || $payType === 'h5';
        //支付收款比例
        $deposit_point = $this->request->param('deposit_point');
        if ($isPc) {
            $payType = 'balance';
        }
        if (!in_array($payType, StoreOrderRepository::PAY_TYPE, true))
            return app('json')->fail(lang('Please_select_the_correct_method_of_payment'));


        //发票信息 暂不处理
        $validate = app()->make(UserReceiptValidate::class);
        foreach ($receipt_data as $receipt) {
            if (!is_array($receipt)) throw new ValidateException(lang("Incorrect_invoice_information"));
            $validate->check($receipt);
        }

        $uid = $this->request->uid();
        if (!($count = count($cartId)) || $count != count($cartRepository->validIntersection($cartId, $uid)))
            return app('json')->fail(lang('parameter_error'));
        if (!$addressId)
            return app('json')->fail(lang('Please_select_address'));

        makeLock()->lock();
        try {
            $groupOrder = $this->repository->v2CreateOrder(array_search($payType, StoreOrderRepository::PAY_TYPE), $this->request->userInfo(), $cartId, $mark, $receipt_data, $takes, $couponIds, $useIntegral, $addressId, $deposit_point,$expressId,$influencer,$refCode);
        } catch (\Throwable $e) {
            makeLock()->unlock();
            $dat = $e->getMessage() . "; -- " . $e->getFile() .' : '.$e->getLine();
            $date = date('Y-m');
            $fi = fopen("PayLog/ErrorOrder_$date.txt",'a+');
            fwrite($fi,date("Y-m-d H:i:s").' : '.$dat. "\r\n");
            fclose($fi);
            throw $e;
        }
        makeLock()->unlock();

        if ($groupOrder['pay_price'] == 0) {
            $this->repository->paySuccess($groupOrder);
            return app('json')->status('success', lang('payment_success'), ['order_id' => $groupOrder['group_order_id']]);
        }
        if ($isPc) {
            return app('json')->success(['order_id' => $groupOrder->group_order_id]);
        }

        try {
            $data = $this->repository->pay($payType, $this->request->userInfo(), $groupOrder, $this->request->param('return_url',''), $this->request->isApp());
            $dat = json_encode($data);
            $date = date('Y-m');
            $fi = fopen("PayLog/createOrder_$date.txt",'a+');
            fwrite($fi,date("Y-m-d H:i:s").' : '.$dat. "\r\n");
            fclose($fi);
            return $data;
        } catch (\Exception $e) {
            $data['error'] = $e->getMessage();
            $data['order_id'] = $groupOrder->group_order_id;
            $dat = json_encode($data);
            $date = date('Y-m');
            $fi = fopen("PayLog/createError_$date.txt",'a+');
            fwrite($fi,date("Y-m-d H:i:s").' : '.$dat. "\r\n");
            fclose($fi);
            return app('json')->status('error', $e->getMessage(), ['order_id' => $groupOrder->group_order_id]);
        }
    }

    /**
     * @param StoreCartRepository $cartRepository
     * @return mixed
     * @author xaboy
     * @day 2020/6/10
     */
    public function createOrder(StoreCartRepository $cartRepository)
    {
        $cartId = (array)$this->request->param('cart_id', []);
        $addressId = (int)$this->request->param('address_id');
        $order_type = (int)$this->request->param('order_type', 0);
        $receipt_data = (array)$this->request->param('receipt_data', []);
        $coupon = (array)$this->request->param('coupon', []);
        $take = (array)$this->request->param('take', []);
        $mark = (array)$this->request->param('mark', []);
        $payType = $this->request->param('pay_type');
        $isPc = $payType === 'pc';
        if ($isPc) {
            $payType = 'balance';
        }
        if (!in_array($payType, StoreOrderRepository::PAY_TYPE))
            return app('json')->fail(lang('Please_select_the_correct_method_of_payment'));
        if (!in_array($order_type, [0, 1, 2, 3, 4]))
            return app('json')->fail(lang('Order_type_error'));

        $validate = app()->make(UserReceiptValidate::class);

        foreach ($receipt_data as $receipt) {
            if (!is_array($receipt)) throw new ValidateException(lang('Incorrect_invoice_information'));
            $validate->check($receipt);
        }

        $uid = $this->request->uid();
        if (!($count = count($cartId)) || $count != count($cartRepository->validIntersection($cartId, $uid)))
            return app('json')->fail(lang('parameter_error'));
        if (!$addressId)
            return app('json')->fail(lang('Please_select_address'));
        makeLock()->lock();
        try {
            if ($order_type == 2) {
                $groupOrder = $this->repository->createPresellOrder($this->request->userInfo(), array_search($payType, StoreOrderRepository::PAY_TYPE), $cartId, $addressId, $coupon, $take, $mark, $receipt_data);
            } else {
                $groupOrder = $this->repository->createOrder($this->request->userInfo(), array_search($payType, StoreOrderRepository::PAY_TYPE), $cartId, $addressId, $coupon, $take, $mark, $receipt_data);
            }
        } catch (\Throwable $e) {
            makeLock()->unlock();
            throw $e;
        }
        makeLock()->unlock();

        if ($groupOrder['pay_price'] == 0) {
            $this->repository->paySuccess($groupOrder);
            return app('json')->status('success', lang('payment_success'), ['order_id' => $groupOrder['group_order_id']]);
        }
        if ($isPc) {
            return app('json')->success(['order_id' => $groupOrder->group_order_id]);
        }
        try {
            return $this->repository->pay($payType, $this->request->userInfo(), $groupOrder, $this->request->param('return_url'), $this->request->isApp());
        } catch (\Exception $e) {
            return app('json')->status('error', $e->getMessage(), ['order_id' => $groupOrder->group_order_id]);
        }
    }

    /**
     * @return mixed
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     * @author xaboy
     * @day 2020/6/10
     */
    public function lst()
    {
        [$page, $limit] = $this->getPage();
        if($this->request->get('paid',0) == 0){
            $paid = 0;
        }else{
            $paid = 2;
        }
        return app('json')->success($this->repository->getList([
            'uid' => $this->request->uid(),
            'paid' => $paid,
            'status' => (int)$this->request->get('status', 0)
        ], $page, $limit));
    }

    /**
     * @param $id
     * @return mixed
     * @author xaboy
     * @day 2020/6/10
     */
    public function detail($id)
    {
        $order = $this->repository->getDetail((int)$id, $this->request->uid());
        if (!$order)
            return app('json')->fail(lang('Order_does_not_exist'));
        if ($order->order_type == 1) {
            $order->append(['take', 'refund_status']);
        }
        $orderList = $order->toArray();
        $product = app()->make(ProductRepository::class);
        $local_max = 0;
        $max = 0;
        foreach ($orderList['orderProduct'] as $k=>$v){
            $productInfo = $product->getToDay(['product_id'=>$v['product_id']]);
            if($local_max < $productInfo['to_days']) $local_max = $productInfo['to_days'];
            if($max < $productInfo['to_days_int']) $max = $productInfo['to_days_int'];
        }
        $orderList['to_days'] = $local_max;
        $orderList['to_days_int'] = $max;
        $orderList['user_address'] = str_replace('--',' ',$orderList['user_address']);

        $common = app()->make(Common::class);
        $orderList['postage'] = $common->getImileInfo($id);
        return app('json')->success($orderList);
    }

    /**
     * @return mixed
     * @author xaboy
     * @day 2020/6/10
     */
    public function number()
    {
        return app('json')->success(['orderPrice' => $this->request->userInfo()->pay_price] + $this->repository->userOrderNumber($this->request->uid()));
    }

    /**
     * @param StoreGroupOrderRepository $groupOrderRepository
     * @return mixed
     * @author xaboy
     * @day 2020/6/10
     */
    public function groupOrderList(StoreGroupOrderRepository $groupOrderRepository)
    {
        [$page, $limit] = $this->getPage();
        $list = $groupOrderRepository->getList(['uid' => $this->request->uid(), 'paid' => 0], $page, $limit);
        return app('json')->success($list);
    }

    /**
     * @param $id
     * @param StoreGroupOrderRepository $groupOrderRepository
     * @return mixed
     * @author xaboy
     * @day 2020/6/10
     */
    public function groupOrderDetail($id, StoreGroupOrderRepository $groupOrderRepository)
    {
        $param = $this->request->param(['paid']);
        if (isset($param['paid']) && !empty($param['paid'])){
            $paid = $param['paid'];
            if($paid == 'undefined') $paid = 0;
        }else{
            $paid = 0;
        }
        $groupOrder = $groupOrderRepository->detail($this->request->uid(), (int)$id ,true, $paid);
        $groupOrder['user_address'] = str_replace('--',' ',$groupOrder['user_address']);
        $data = $groupOrder->append(['cancel_time', 'cancel_unix'])->toArray();
        $order_id = $data['orderList'][0]['order_id'];
        $common = app()->make(Common::class);
        $data['postage'] = $common->getImileInfo($order_id);
        if (!$groupOrder)
            return app('json')->fail(lang('Order_does_not_exist'));
        else
            return app('json')->success($data);
    }

    public function groupOrderStatus($id, StoreGroupOrderRepository $groupOrderRepository)
    {
        $groupOrder = $groupOrderRepository->status($this->request->uid(), intval($id));
        if (!$groupOrder)
            return app('json')->fail(lang('Order_does_not_exist'));
        if ($groupOrder->paid) $groupOrder->append(['give_coupon']);
        $activity_type = 0;
        $activity_id = 0;
        foreach ($groupOrder->orderList as $order) {
            $activity_type = max($order->activity_type, $activity_type);
            if ($order->activity_type == 4 && $groupOrder->paid) {
                $order->append(['orderProduct']);
                $activity_id = $order->orderProduct[0]['activity_id'];
            }
        }
        $groupOrder->activity_type = $activity_type;
        $groupOrder->activity_id = $activity_id;
        $data = $groupOrder->toArray();
        $order_id = $data['orderList'][0]['order_id'];
        $common = app()->make(Common::class);
        $data['postage'] = $common->getImileInfo($order_id);
        return app('json')->success($data);
    }

    /**
     * 订单详情
     * @param $id
     * @param StoreGroupOrderRepository $groupOrderRepository
     * @return mixed
     * @author xaboy
     * @day 2020/6/10
     */
    public function cancelGroupOrder($id, StoreGroupOrderRepository $groupOrderRepository)
    {
        $groupOrderRepository->cancel((int)$id, $this->request->uid());
        return app('json')->success(lang('Cancel_the_success'));
    }

    //订单支付
    public function groupOrderPay($id, StoreGroupOrderRepository $groupOrderRepository)
    {
        //TODO 佣金结算,佣金退回,物流查询
        $type = $this->request->param('type');
        $paid = $this->request->param('paid',0);
        $clearanceType = $this->request->param('clearance_type');
        if (!in_array($type, StoreOrderRepository::PAY_TYPE))
            return app('json')->fail(lang('Please_select_the_correct_method_of_payment'));

        $userVisitRepository = app()->make(UserVisitRepository::class);
        $page = "点击 $type 支付";
        $uid = $this->request->uid();
        $server = $this->request->server();
        $ip = $server['HTTP_X_FORWARDED_FOR'];
        $user_agent = $server['HTTP_USER_AGENT'];
        $remote_addr = $server['HTTP_CF_CONNECTING_IP'];
        $device = get_mobile_info($server['HTTP_USER_AGENT']);
        $userVisitRepository->visitAll($uid, $page,'pay',$device,$ip,$user_agent,$remote_addr);
        $groupOrder = $groupOrderRepository->detail($this->request->uid(), (int)$id, false, $paid);
        if (!$groupOrder) return app('json')->fail(lang('The_order_does_not_exist_or_has_been_paid'));

        $this->repository->changePayType($groupOrder, array_search($type, StoreOrderRepository::PAY_TYPE),$clearanceType);

        if ($groupOrder['pay_price'] == 0) {
            $this->repository->paySuccess($groupOrder);
            return app('json')->status('success', lang('payment_success'), ['order_id' => $groupOrder['group_order_id']]);
        }
        if($type == 'Mercado'){
            $redis = new Redis();
            $redis->connect(env('REDIS.REDIS_HOSTNAME'), env('REDIS.PORT'));
            $redis->auth(env('REDIS.REDIS_PASSWORD'));
            $redis->rPush('check_mercado:ids', $groupOrder['group_order_sn']);
            $param = [
                'id' => $groupOrder['group_order_sn'],
                'close_time' => strtotime('+8 hours')
            ];
            $redis->set("check_mercado:".$groupOrder['group_order_sn'],json_encode($param));
            $redis->rPush('check_mercado:ids', $groupOrder['group_order_sn']);
        }
        //pixel
        $products = [];
        $contentIds = [];
        $total_num = 0;
        foreach ($groupOrder['orderList'][0]['orderProduct'] as $k=>$v){
            //pixel
            $contentIds[] = $v['cart_info']['product']['product_id'];
            $products[] = [
                'id' => $v['cart_info']['product']['product_id'],
                'quantity'  => $v['product_num'],
                'item_price' => $v['product_price']
            ];
            $total_num += (int)$v['product_num'];
        }
        $user = app()->make(UserRepository::class)->get($groupOrder['uid']);
        if($user['facebook_pixel']){
            $server = $this->request->server();
            $cookie = $this->request->cookie();
            $order = app()->make(StoreOrderRepository::class);
            $cartIds = $order->getCartIds($groupOrder['group_order_id']);
            $cart = app()->make(StoreCartRepository::class);
            $products = $cart->getProductIds($cartIds);
            $product_id = [];
            $contents = [];
            foreach ($products as $k=>$v){
                $product_id[] = $v['product_id'];
                $contents[] = [
                    'id' => $v['product_id'],
                    'quantity' => $v['cart_num'],
                    'item_price' => $v['price']
                ];
            }

            $customData = [
                'currency'      => 'MXN',
                'value'         => $groupOrder['total_price'],
                'content_type'  => 'product',
                'content_ids'   => $product_id,
                'num_items'     => $groupOrder['total_num'],
                'contents'      => $contents,
            ];
            Common::sendFbEvent('InitiateCheckout',$customData,$user,$server,$cookie);
        }
        try {
            return $this->repository->pay($type, $this->request->userInfo(), $groupOrder, $this->request->param('return_url'), $this->request->isApp());
        } catch (\Exception $e) {
            return app('json')->status('error', $e->getMessage(), ['order_id' => $groupOrder['group_order_id']]);
        }
    }

    //订单线下支付
    public function orderOfflinePay($id, StoreGroupOrderRepository $groupOrderRepository)
    {
        //TODO 佣金结算,佣金退回,物流查询
        $type = $this->request->param('type');
        $paid = $this->request->param('paid');
        $clearanceType = $this->request->param('clearance_type');
//        dd($type,$paid,$clearanceType,$this->request->uid());
        if (!in_array($type, StoreOrderRepository::PAY_TYPE))
            return app('json')->fail(lang('Please_select_the_correct_method_of_payment'));

        $userVisitRepository = app()->make(UserVisitRepository::class);
        $page = '点击SPEI支付';
        $uid = $this->request->uid();
        $server = $this->request->server();
        $ip = $server['HTTP_X_FORWARDED_FOR'];
        $user_agent = $server['HTTP_USER_AGENT'];
        $remote_addr = $server['HTTP_CF_CONNECTING_IP'];
        $device = get_mobile_info($server['HTTP_USER_AGENT']);
        $userVisitRepository->visitAll($uid, $page,'pay',$device,$ip,$user_agent,$remote_addr);
        $groupOrder = $groupOrderRepository->detail($this->request->uid(), (int)$id, false, $paid);
        if (!$groupOrder) return app('json')->fail(lang('The_order_does_not_exist_or_has_been_paid'));

        $this->repository->changePayType($groupOrder, array_search($type, StoreOrderRepository::PAY_TYPE),$clearanceType);
        $offlineInfo = $this->request->param('offline_info');

        $order = \app()->make(\app\common\model\store\order\StoreOrder::class)->where('group_order_id',$id)->select();
        $res = false;
        foreach ($order as $k=>$v){
            $orderId = $v['order_id'];
            $exit = app()->make(StoreOrderOffline::class)
                ->where('order_id',$orderId)
                ->where('type',$offlineInfo['type'])
                ->findOrEmpty();

            if (!$exit->isEmpty()){
                return app('json')->fail(lang('Do not resubmit'));
            }

            $offlineInfo['order_id'] = $orderId;
            $res = app()->make(StoreOrderOffline::class)
                ->create($offlineInfo);
        }

        if ($res){
            YunxinSmsService::sendMessage('DELIVER_NOTICE_ADMIN_SPEI',$id);
            $user = app()->make(UserRepository::class)->get($groupOrder['uid']);
            if($user['facebook_pixel']){
                $server = $this->request->server();
                $cookie = $this->request->cookie();
                $order = app()->make(StoreOrderRepository::class);
                $cartIds = $order->getCartIds($groupOrder['group_order_id']);
                $cart = app()->make(StoreCartRepository::class);
                $products = $cart->getProductIds($cartIds);
                $product_id = [];
                $contents = [];
                foreach ($products as $k=>$v){
                    $product_id[] = $v['product_id'];
                    $contents[] = [
                        'id' => $v['product_id'],
                        'quantity' => $v['cart_num'],
                        'item_price' => $v['price']
                    ];
                }

                $customData = [
                    'currency'      => 'MXN',
                    'value'         => $groupOrder['total_price'],
                    'content_type'  => 'product',
                    'content_ids'   => $product_id,
                    'num_items'     => $groupOrder['total_num'],
                    'contents'      => $contents,
                ];
                Common::sendFbEvent('InitiateCheckout',$customData,$user,$server,$cookie);
            }
            return app('json')->success('success',$res);
        }

        return app('json')->fail(lang('Do not resubmit'));
    }

    public function take($id)
    {
        $this->repository->takeOrder($id, $this->request->userInfo());
        return app('json')->success(lang('success'));
    }

    public function express($id)
    {
        $order = $this->repository->getWhere(['order_id' => $id, 'is_del' => 0]);
        if (!$order)
            return app('json')->fail(lang('Order_does_not_exist'));
        if (!$order->delivery_type || !$order->delivery_id)
            return app('json')->fail(lang('The_order_is_not_shipped'));
        $express = $this->repository->express($id, null);
        $order->append(['orderProduct']);
        return app('json')->success(compact('express', 'order'));
    }

    public function verifyCode($id)
    {
        $order = $this->repository->getWhere(['order_id' => $id, 'uid' => $this->request->uid(), 'is_del' => 0, 'order_type' => 1]);
        if (!$order)
            return app('json')->fail(lang('Wrong_order_status'));
//        $type = $this->request->param('type');
        return app('json')->success(['qrcode' => $this->repository->wxQrcode($id, $order->verify_code)]);
//        return app('json')->success(['qrcode' => $type == 'routine' ? $this->repository->routineQrcode($id, $order->verify_code) : $this->repository->wxQrcode($id, $order->verify_code)]);
    }

    public function del($id)
    {
        $this->repository->userDel($id, $this->request->uid());
        return app('json')->success(lang('successfully_delete'));
    }

    public function address(){
        $code = input('code');
        $url = public_path()."address/";
        if($code == "list"){
            $url .= "addresslist";
        }else{
            $url .= $code;
        }
        if(!file_exists($url.".json")) return app('json')->fail(lang('parameter_error'));
        $file = file_get_contents($url.".json");
        $array = json_decode($file,true);
        $data = $array['data'];
        if($code == "list"){
            $data['result'] = $data['children'];
            unset($data['children']);
        }
        return app('json')->success($data);
    }

    public function cancelLst()
    {
        [$page, $limit] = $this->getPage();
        return app('json')->success($this->repository->getCancel([
            'uid' => $this->request->uid()
        ], $page, $limit));
    }

    public function fqCreateOrderX(StoreCartRepository $cartRepository)
    {
        $cartId = (array)$this->request->param('cart_id', []);
        $addressId = (int)$this->request->param('address_id');
        $order_type = (int)$this->request->param('order_type', 0);
        $receipt_data = (array)$this->request->param('receipt_data', []);
        $coupon = (array)$this->request->param('coupon', []);
        $take = (array)$this->request->param('take', []);
        $mark = (array)$this->request->param('mark', []);
        $payType = $this->request->param('pay_type');
        $isPc = $payType === 'pc';
        if ($isPc) {
            $payType = 'balance';
        }
        if (!in_array($payType, StoreOrderRepository::PAY_TYPE))
            return app('json')->fail(lang('Please_select_the_correct_method_of_payment'));
        if (!in_array($order_type, [0, 1, 2, 3, 4]))
            return app('json')->fail(lang('Order_type_error'));

        $validate = app()->make(UserReceiptValidate::class);

        foreach ($receipt_data as $receipt) {
            if (!is_array($receipt)) throw new ValidateException(lang('Incorrect_invoice_information'));
            $validate->check($receipt);
        }

        $uid = $this->request->uid();
        if (!($count = count($cartId)) || $count != count($cartRepository->validIntersection($cartId, $uid)))
            return app('json')->fail(lang('parameter_error'));
        if (!$addressId)
            return app('json')->fail(lang('Please_select_address'));
        makeLock()->lock();
        try {
            if ($order_type == 2) {
                $groupOrder = $this->repository->createPresellOrder($this->request->userInfo(), array_search($payType, StoreOrderRepository::PAY_TYPE), $cartId, $addressId, $coupon, $take, $mark, $receipt_data);
            } else {
                $groupOrder = $this->repository->createOrder($this->request->userInfo(), array_search($payType, StoreOrderRepository::PAY_TYPE), $cartId, $addressId, $coupon, $take, $mark, $receipt_data);
            }
        } catch (\Throwable $e) {
            makeLock()->unlock();
            throw $e;
        }
        makeLock()->unlock();

        if ($groupOrder['pay_price'] == 0) {
            $this->repository->paySuccess($groupOrder);
            return app('json')->status('success', lang('payment_success'), ['order_id' => $groupOrder['group_order_id']]);
        }
        if ($isPc) {
            return app('json')->success(['order_id' => $groupOrder->group_order_id]);
        }
        try {
            return $this->repository->pay($payType, $this->request->userInfo(), $groupOrder, $this->request->param('return_url'), $this->request->isApp());
        } catch (\Exception $e) {
            return app('json')->status('error', $e->getMessage(), ['order_id' => $groupOrder->group_order_id]);
        }
    }

    public function fqrOfflinePay($id, StoreGroupOrderRepository $groupOrderRepository)
    {
        //TODO 佣金结算,佣金退回,物流查询
        $type = $this->request->param('type');
        $paid = $this->request->param('paid');
        $clearanceType = $this->request->param('clearance_type');
//        dd($type,$paid,$clearanceType,$this->request->uid());
        if (!in_array($type, StoreOrderRepository::PAY_TYPE))
            return app('json')->fail(lang('Please_select_the_correct_method_of_payment'));

        $userVisitRepository = app()->make(UserVisitRepository::class);
        $page = '点击SPEI支付';
        $uid = $this->request->uid();
        $server = $this->request->server();
        $ip = $server['HTTP_X_FORWARDED_FOR'];
        $user_agent = $server['HTTP_USER_AGENT'];
        $remote_addr = $server['HTTP_CF_CONNECTING_IP'];
        $device = get_mobile_info($server['HTTP_USER_AGENT']);
        $userVisitRepository->visitAll($uid, $page,'pay',$device,$ip,$user_agent,$remote_addr);
        $groupOrder = $groupOrderRepository->detail($this->request->uid(), (int)$id, false, $paid);
        if (!$groupOrder) return app('json')->fail(lang('The_order_does_not_exist_or_has_been_paid'));

        $this->repository->changePayType($groupOrder, array_search($type, StoreOrderRepository::PAY_TYPE),$clearanceType);
        $offlineInfo = $this->request->param('offline_info');

        $order = \app()->make(\app\common\model\store\order\StoreOrder::class)->where('group_order_id',$id)->select();
        $res = false;
        foreach ($order as $k=>$v){
            $orderId = $v['order_id'];
            $exit = app()->make(StoreOrderOffline::class)
                ->where('order_id',$orderId)
                ->where('type',$offlineInfo['type'])
                ->findOrEmpty();

            if (!$exit->isEmpty()){
                return app('json')->fail(lang('Do not resubmit'));
            }

            $offlineInfo['order_id'] = $orderId;
            $res = app()->make(StoreOrderOffline::class)
                ->create($offlineInfo);
        }

        if ($res){
            YunxinSmsService::sendMessage('DELIVER_NOTICE_ADMIN_SPEI',$id);
            $user = app()->make(UserRepository::class)->get($groupOrder['uid']);
            if($user['facebook_pixel']){
                $server = $this->request->server();
                $cookie = $this->request->cookie();
                $order = app()->make(StoreOrderRepository::class);
                $cartIds = $order->getCartIds($groupOrder['group_order_id']);
                $cart = app()->make(StoreCartRepository::class);
                $products = $cart->getProductIds($cartIds);
                $product_id = [];
                $contents = [];
                foreach ($products as $k=>$v){
                    $product_id[] = $v['product_id'];
                    $contents[] = [
                        'id' => $v['product_id'],
                        'quantity' => $v['cart_num'],
                        'item_price' => $v['price']
                    ];
                }

                $customData = [
                    'currency'      => 'MXN',
                    'value'         => $groupOrder['total_price'],
                    'content_type'  => 'product',
                    'content_ids'   => $product_id,
                    'num_items'     => $groupOrder['total_num'],
                    'contents'      => $contents,
                ];
                Common::sendFbEvent('InitiateCheckout',$customData,$user,$server,$cookie);
            }
            return app('json')->success('success',$res);
        }

        return app('json')->fail(lang('Do not resubmit'));
    }
}
