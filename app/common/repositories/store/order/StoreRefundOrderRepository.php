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


use app\common\dao\store\order\StoreOrderDao;
use app\common\dao\store\order\StoreOrderProductDao;
use app\common\dao\store\order\StoreRefundOrderDao;
use app\common\model\store\order\StoreOrder;
use app\common\model\store\order\PresellOrder;
use app\common\model\store\order\StoreRefundOrder;
use app\common\model\store\order\StoreRefundProduct;
use app\common\repositories\BaseRepository;
use app\common\repositories\store\product\ProductRepository;
use app\common\repositories\store\shipping\InfluencerBillRepository;
use app\common\repositories\store\shipping\InfluencerLinkRepository;
use app\common\repositories\store\shipping\InfluencerOrderRepository;
use app\common\repositories\store\shipping\InfluencerRepository;
use app\common\repositories\system\merchant\FinancialRecordRepository;
use app\common\repositories\system\merchant\MerchantRepository;
use app\common\repositories\user\UserBillRepository;
use app\common\repositories\user\UserRepository;
use app\controller\api\Common;
use app\controller\merchant\store\order\RefundOrder;
use crmeb\jobs\SendSmsJob;
use crmeb\jobs\SendTemplateMessageJob;
use crmeb\services\AlipayService;
use crmeb\services\ExpressService;
use crmeb\services\MercadoService;
use crmeb\services\PayPalService;
use crmeb\services\SwooleTaskService;
use crmeb\services\YunxinSmsService;
use Exception;
use FormBuilder\Factory\Elm;
use FormBuilder\Form;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\Queue;
use think\facade\Route;
use crmeb\services\WechatService;
use crmeb\services\MiniProgramService;
use think\Model;

/**
 * Class StoreRefundOrderRepository
 * @package app\common\repositories\store\order
 * @author xaboy
 * @day 2020/6/12
 * @mixin StoreRefundOrderDao
 */
class StoreRefundOrderRepository extends BaseRepository
{
    /**
     * StoreRefundOrderRepository constructor.
     * @param StoreRefundOrderDao $dao
     */
    public function __construct(StoreRefundOrderDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * @param array $products
     * @return int|string
     * @author xaboy
     * @day 2020/6/12
     */
    public function getRefundTotalPrice($products)
    {
        $totalRefundPrice = 0;
        foreach ($products as $product) {
            $totalRefundPrice = bcadd(bcmul(bcdiv($product['product_price'], $product['product_num'], 2), $product['refund_num'], 2), $totalRefundPrice, 2);
        }

        return $totalRefundPrice;
    }

    /**
     * @param array $where
     * @param $page
     * @param $limit
     * @return array
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author xaboy
     * @day 2020/6/12
     */
    public function userList(array $where, $page, $limit)
    {
        $query = $this->dao->search($where);
        $count = $query->count();
        $list = $query->setOption('field', [])->field('refund_order_id,refund_price,mer_id,status')
            ->with(['merchant' => function ($query) {
                $query->field('mer_name,mer_id');
            }, 'refundProduct.product'])->page($page, $limit)->select();
        return compact('list', 'count');
    }

    /**
     * @param $id
     * @param $uid
     * @return array|Model|null
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author xaboy
     * @day 2020/6/12
     */
    public function userDetail($id, $uid)
    {
        return $this->dao->search([
            'id' => $id,
            'uid' => $uid,
            'is_del' => 0,
        ])->with('refundProduct.product')->append(['auto_refund_time'])->find();
    }

    /**
     * @param $id
     * @param $uid
     * @author xaboy
     * @day 2020/6/17
     */
    public function userDel($id, $uid)
    {
        Db::transaction(function () use ($uid, $id) {
            $this->dao->userDel($uid, $id);
            app()->make(StoreRefundStatusRepository::class)->status($id, 'delete', '删除记录');
        });
    }

    public function createRefund(StoreOrder $order, $refund_type = 1, $refund_message = '自动发起退款')
    {
        $orderId = $order->order_id;
        $products = $order->orderProduct;
        $totalRefundPrice = (!$order->status || $order->status == 9) ? $order->pay_postage : 0;
        $totalRefundNum = 0;
        $total_extension_one = 0;
        $total_extension_two = 0;
        $total_integral = 0;
        foreach ($products as $product) {
            if ($product['extension_one'] > 0)
                $total_extension_one = bcadd($total_extension_one, bcmul($product['refund_num'], $product['extension_one'], 2), 2);
            if ($product['extension_two'] > 0)
                $total_extension_two = bcadd($total_extension_two, bcmul($product['refund_num'], $product['extension_two'], 2), 2);
            if ($product['integral'] > 0)
                $total_integral = bcadd($total_integral, bcmul($product['refund_num'], $product['integral'], 0), 0);
            $totalRefundNum += $product['refund_num'];
            if ($product['product_price'] > 0)
                $totalRefundPrice = bcadd(bcmul(bcdiv($product['product_price'], $product['product_num'], 2), $product['refund_num'], 2), $totalRefundPrice, 2);
        }
        $data = compact('refund_message', 'refund_type');
        $data['refund_price'] = $totalRefundPrice;
        $data['order_id'] = $orderId;
        $data['uid'] = $order->uid;
        $data['mer_id'] = $order->mer_id;
        $data['refund_order_sn'] = $this->getNewOrderId();
        $data['refund_num'] = $totalRefundNum;
        $data['extension_one'] = $total_extension_one;
        $data['extension_two'] = $total_extension_two;
        $data['integral'] = $total_integral;
        return Db::transaction(function () use ($data, $products, $order) {
            $refund = $this->dao->create($data);
            $refundProduct = [];
            foreach ($products as $product) {
                $refundProduct[] = [
                    'refund_num' => $product['refund_num'],
                    'refund_order_id' => $refund->refund_order_id,
                    'order_product_id' => $product['order_product_id']
                ];
                $product->refund_num = 0;
                $product->is_refund = 1;
                $product->save();
            }
            app()->make(StoreRefundStatusRepository::class)->status($refund->refund_order_id, 'create', '创建批量退款单');
            app()->make(StoreRefundProductRepository::class)->insertAll($refundProduct);
            return $refund;
        });
    }

    /**
     * @param StoreOrder $order
     * @param array $ids
     * @param $uid
     * @param array $data
     * @return mixed
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author xaboy
     * @day 2020/6/17
     */
    public function refunds(StoreOrder $order, array $ids, $uid, array $data)
    {
        $orderId = $order->order_id;
        $products = app()->make(StoreOrderProductDao::class)->userRefundProducts($ids, $uid, $orderId);
        $refund = $this->dao->getWhere(['order_id'=>$orderId]);
        if(!$refund){
            if (empty($products) || count($ids) != count($products) || count($ids) == 0)
                throw new ValidateException(lang('The_order_has_been_refunded_or_is_being_refunded'));
        }

        $totalRefundPrice = !$order->status ? $order->pay_postage : 0;
        $totalRefundNum = 0;
        $total_extension_one = 0;
        $total_extension_two = 0;
        $integral = 0;
        foreach ($products as $product) {
            if ($product['extension_one'] > 0)
                $total_extension_one = bcadd($total_extension_one, bcmul($product['refund_num'], $product['extension_one'], 2), 2);
            if ($product['extension_two'] > 0)
                $total_extension_two = bcadd($total_extension_two, bcmul($product['refund_num'], $product['extension_two'], 2), 2);
            $totalRefundNum += $product['refund_num'];
            if ($product['product_price'] > 0)
                $totalRefundPrice = bcadd(bcmul(bcdiv($product['product_price'], $product['product_num'], 2), $product['refund_num'], 2), $totalRefundPrice, 2);
            if ($product['integral'] > 0) {
                $integral = bcadd(bcmul($product['integral'], $product['refund_num'], 0), $integral, 0);
            }
        }
//        if ($totalRefundPrice < $data['refund_price'])
//            throw new ValidateException('最高可退款' . floatval($totalRefundPrice) . '元');

        $data['order_id'] = $orderId;
        $data['uid'] = $uid;
        $data['mer_id'] = app()->make(StoreOrderRepository::class)->getMerId($data['order_id']);
        $data['refund_order_sn'] = $this->getNewOrderId();
        $data['refund_num'] = $totalRefundNum;
        $data['extension_one'] = $total_extension_one;
        $data['integral'] = $integral;
        $data['extension_two'] = $total_extension_two;
        $data['influencer'] = $order->influencer;
        $data['order_create_time'] = $order->create_time;
        //$data['refund_type'] = 1;
        return Db::transaction(function () use ($data, $products, $order) {
            $refund = $this->dao->getWhere(['order_id'=>$data['order_id']]);
            if($refund){
                $data['status'] = 0;
                $this->dao->update($refund->refund_order_id,$data);
            }else{
                $refund = $this->dao->create($data);
                $refundProduct = [];
                foreach ($products as $product) {
                    $refundProduct[] = [
                        'refund_num' => $product['refund_num'],
                        'refund_order_id' => $refund->refund_order_id,
                        'order_product_id' => $product['order_product_id']
                    ];
                    $product->refund_num = 0;
                    $product->is_refund = 1;
                    $product->save();
                }
                app()->make(StoreRefundProductRepository::class)->insertAll($refundProduct);
            }

            app()->make(StoreRefundStatusRepository::class)->status($refund->refund_order_id, 'create', '创建批量退款单');
            $this->applyRefundAfter($refund, $order);
            return $refund;
        });
    }

    public function applyRefundAfter($refund, $order)
    {
        $tempData = ['tempCode' => 'ORDER_REFUND_STATUS', 'id' => $refund->refund_order_id];
        Queue::push(SendTemplateMessageJob::class, $tempData);
        Queue::push(SendSmsJob::class, [
            'tempId' => 'ADMIN_RETURN_GOODS_CODE',
            'id' => $refund->refund_order_id
        ]);
        SwooleTaskService::merchant('notice', [
            'type' => 'new_refund_order',
            'data' => [
                'title' => '新退款单',
                'message' => '您有一个新的退款单',
                'id' => $refund->refund_order_id
            ]
        ], $order->mer_id);
    }

    /**
     * @param StoreOrder $order
     * @param $productId
     * @param $num
     * @param $uid
     * @param array $data
     * @return mixed
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author xaboy
     * @day 2020/6/17
     */
    public function refund(StoreOrder $order, $productId, $num, $uid, array $data)
    {
        $orderId = $order->order_id;
        //TODO 订单状态生成佣金
        $product = app()->make(StoreOrderProductRepository::class)->userRefundProducts([$productId], $uid, $orderId);
        if (!$product)
            throw new ValidateException('请选择正确的退款商品');
        $product = $product[0];
        if ($product['refund_num'] < $num)
            throw new ValidateException('可退款商品不足' . floatval($num) . '件');
        $refundPrice = !$order->status ? $order->pay_postage : 0;
        if ($product['product_price'] > 0)
            $refundPrice = bcadd($refundPrice, bcmul(bcdiv($product['product_price'], $product['product_num'], 2), $num, 2), 2);
        if ($refundPrice < $data['refund_price'])
            throw new ValidateException('最高可退款' . floatval($refundPrice) . '元');
        $data['order_id'] = $product['order_id'];

        $total_extension_one = 0;
        $total_extension_two = 0;
        if ($product['extension_one'] > 0)
            $total_extension_one = bcmul($num, $product['extension_one'], 2);
        if ($product['extension_two'] > 0)
            $total_extension_two = bcmul($num, $product['extension_two'], 2);

        $data['uid'] = $product['uid'];
        $data['mer_id'] = app()->make(StoreOrderRepository::class)->getMerId($data['order_id']);
        $data['refund_order_sn'] = $this->getNewOrderId();
        $data['refund_num'] = $num;
        $data['extension_one'] = $total_extension_one;
        $data['extension_two'] = $total_extension_two;
        $data['integral'] = $product['integral'] > 0 ? bcmul($product['integral'], $num, 0) : 0;
        return Db::transaction(function () use ($order, $data, $product, $productId, $num) {
            $refund = $this->dao->create($data);
            app()->make(StoreRefundProductRepository::class)->create([
                'refund_num' => $num,
                'refund_order_id' => $refund->refund_order_id,
                'order_product_id' => $productId
            ]);
            $product->refund_num -= $num;
            $product->is_refund = 1;
            $product->save();
            app()->make(StoreRefundStatusRepository::class)->status($refund->refund_order_id, 'create', '创建退款单');
            $this->applyRefundAfter($refund, $order);
            return $refund;
        });
    }


    /**
     * @return string
     * @author xaboy
     * @day 2020/6/9
     */
    public function getNewOrderId()
    {
        list($msec, $sec) = explode(' ', microtime());
        $msectime = number_format((floatval($msec) + floatval($sec)) * 1000, 0, '', '');
        $orderId = 'rwx' . $msectime . mt_rand(10000, max(intval($msec * 10000) + 10000, 98369));
        return $orderId;
    }

    /**
     * aa
     * @param array $where
     * @param int $page
     * @param int $limit
     * @return array
     * @author Qinii
     * @day 2020-06-12
     */
    public function getList(array $where, int $page, int $limit)
    {
        $query = $this->dao->search($where)->where('is_system_del', 0)->with(['order' => function ($query) {
            $query->field('order_id,order_sn,activity_type,real_name,user_address');
        }, 'refundProduct.product', 'user' => function ($query) {
            $query->field('uid,nickname,phone');
        }])->order('create_time DESC');
        $count = $query->count();
        $list = $query->page($page, $limit)->select();
        $stat = [
            'count' => $this->dao->getWhereCount(['is_system_del' => 0, 'mer_id' => $where['mer_id']]),
            'audit' => $this->dao->getWhereCount(['is_system_del' => 0, 'mer_id' => $where['mer_id'], 'status' => 0]),
            'refuse' => $this->dao->getWhereCount(['is_system_del' => 0, 'mer_id' => $where['mer_id'], 'status' => -1]),
            'agree' => $this->dao->getWhereCount(['is_system_del' => 0, 'mer_id' => $where['mer_id'], 'status' => 1]),
            'backgood' => $this->dao->getWhereCount(['is_system_del' => 0, 'mer_id' => $where['mer_id'], 'status' => 2]),
            'end' => $this->dao->getWhereCount(['is_system_del' => 0, 'mer_id' => $where['mer_id'], 'status' => 3]),
            'delivery' => $this->dao->getWhereCount(['is_system_del' => 0, 'mer_id' => $where['mer_id'], 'status' => 5]),
            'final_audit' => $this->dao->getWhereCount(['is_system_del' => 0, 'mer_id' => $where['mer_id'], 'status' => 6]),
        ];
        return compact('count', 'list', 'stat');
    }

    //
    public function getAdminList(array $where, int $page, int $limit)
    {
        $query = $this->dao->search($where)->with(['order' => function ($query) {
            $query->field('order_id,order_sn,activity_type,pay_type,paid,pay_time');
        }, 'refundProduct.product', 'user' => function ($query) {
            $query->field('uid,nickname,phone');
        }]);
        $count = $query->count();
        $list = $query->page($page, $limit)->select();
        $stat = [
            'count' => $this->dao->getWhereCount(['is_system_del' => 0, 'mer_id' => $where['mer_id']]),
            'audit' => $this->dao->getWhereCount(['is_system_del' => 0, 'mer_id' => $where['mer_id'], 'status' => 0]),
            'refuse' => $this->dao->getWhereCount(['is_system_del' => 0, 'mer_id' => $where['mer_id'], 'status' => -1]),
            'agree' => $this->dao->getWhereCount(['is_system_del' => 0, 'mer_id' => $where['mer_id'], 'status' => 1]),
            'backgood' => $this->dao->getWhereCount(['is_system_del' => 0, 'mer_id' => $where['mer_id'], 'status' => 2]),
            'end' => $this->dao->getWhereCount(['is_system_del' => 0, 'mer_id' => $where['mer_id'], 'status' => 3]),
            'delivery' => $this->dao->getWhereCount(['is_system_del' => 0, 'mer_id' => $where['mer_id'], 'status' => 5]),
            'final_audit' => $this->dao->getWhereCount(['is_system_del' => 0, 'mer_id' => $where['mer_id'], 'status' => 6]),
        ];
        return compact('count', 'list', 'stat');
    }


    /**
     * TODO 总后台所有订单
     * @param array $where
     * @param int $page
     * @param int $limit
     * @return array
     * @author Qinii
     * @day 2020-06-25
     */
    public function getAllList(array $where, int $page, int $limit)
    {
        $query = $this->dao->search($where)->with(['order' => function ($query) {
            $query->field('order_id,order_sn,activity_type,pay_type');
        }, 'merchant' => function ($query) {
            $query->field('mer_id,mer_name,is_trader');
        }, 'refundProduct.product', 'user' => function ($query) {
            $query->field('uid,nickname,phone');
        }]);
        $count = $query->count();
        $list = $query->page($page, $limit)->select();
        $stat = [
            'all' => $this->dao->getWhereCount([]),
            'audit' => $this->dao->getWhereCount(['status' => 0]),
            'refuse' => $this->dao->getWhereCount(['status' => -1]),
            'agree' => $this->dao->getWhereCount(['status' => 1]),
            'backgood' => $this->dao->getWhereCount(['status' => 2]),
            'end' => $this->dao->getWhereCount(['status' => 3]),
            'plat_audit' => $this->dao->getWhereCount(['status' => 4]),
        ];
        return compact('count', 'list', 'stat');
    }

    public function reconList($where, $page, $limit)
    {
        $ids = app()->make(MerchantReconciliationOrderRepository::class)->getIds($where);
        $query = $this->dao->search([])->whereIn('refund_order_id', $ids)->with(['order' => function ($query) {
            $query->field('order_id,order_sn,activity_type');
        }, 'refundProduct.product', 'user' => function ($query) {
            $query->field('uid,nickname,phone');
        }]);
        $count = $query->count();
        $list = $query->page($page, $limit)->select();

        return compact('count', 'list');
    }

    /**
     * @param int $merId
     * @param int $id
     * @return bool
     * @author Qinii
     * @day 2020-06-12
     */
    public function getStatusExists(int $merId, int $id)
    {
        $where = [
            'refund_order_id' => $id,
            //'status' => 0,
        ];
        return $this->dao->getFieldExists($where);
    }

    public function gStatusExists(int $merId, int $id)
    {
        $where = [
            'refund_order_id' => $id,
            //'status' => 0,
        ];
        return $this->dao->getFieldFind($where);
    }

    /**
     * TODO 是否为收到退货状态
     * @param int $merId
     * @param int $id
     * @return bool
     * @author Qinii
     * @day 2020-06-13
     */
    public function getRefundPriceExists(int $merId, int $id)
    {
        $where = [
            'mer_id' => $merId,
            'refund_order_id' => $id,
            'status' => 2,
        ];
        return $this->dao->getFieldExists($where);
    }

    public function getRefundDeliveryExists(int $merId, int $id)
    {
        $where = [
            'mer_id' => $merId,
            'refund_order_id' => $id,
            //'status' => 5,
        ];
        return $this->dao->getFieldExists($where);
    }

    public function getIsRefund(int $id)
    {
        $where = [
            'order_id' => $id,
            'status' => ['IN','0,1,2,3,4,5'],
        ];
        return $this->dao->getFieldExists($where);
    }

    public function getUserDelExists(int $merId, int $id)
    {
        $where = [
            'mer_id' => $merId,
            'refund_order_id' => $id,
            'is_del' => 1,
        ];
        return $this->dao->getFieldExists($where);
    }

    /**
     * @param int $merId
     * @param int $id
     * @return bool
     * @author Qinii
     * @day 2020-06-12
     */
    public function getExistsById(int $merId, int $id)
    {
        $where = [
            'mer_id' => $merId,
            'refund_order_id' => $id,
        ];
        return $this->dao->getFieldExists($where);
    }

    public function markForm($id)
    {
        $data = $this->dao->get($id);
        $form = Elm::createForm(Route::buildUrl('merchantStoreRefundMark', ['id' => $id])->build());
        $form->setRule([
            Elm::text('mer_mark', '备注', $data['mer_mark'])
        ]);

        return $form->setTitle('备注信息');
    }

    public function adminMarkForm($id)
    {
        $data = $this->dao->get($id);
        $form = Elm::createForm(Route::buildUrl('systemMerchantRefundOrderMark', ['id' => $id])->build());
        $form->setRule([
            Elm::text('admin_mark', '备注', $data['admin_mark'])
        ]);

        return $form->setTitle('备注信息');
    }

    /**
     * TODO 退款单已发货
     * @param $id
     * @return Form
     * @author Qinii
     * @day 2020-06-13
     */

    public function backGoods($uid, $id, $data)
    {
        $refund = $this->userDetail($id, $uid);
        if (!$refund)
            throw new ValidateException('退款单不存在');
        if ($refund->status != 1)
            throw new ValidateException('退款单状态有误');
        $refund->status = 2;
        $refund->status_time = date('Y-m-d H:i:s');
        Db::transaction(function () use ($refund, $data, $id) {
            $refund->save($data);
            app()->make(StoreRefundStatusRepository::class)->status($id, 'back_goods', '已发货');
        });
        Queue::push(SendSmsJob::class, [
            'tempId' => 'ADMIN_DELIVERY_CODE',
            'id' => $id
        ]);
        return true;
    }

    /**
     * TODO
     * @param $id
     * @return Form
     * @author Qinii
     * @day 2020-06-13
     */
    public function statusForm($id,$merId = 0)
    {
        $res = $this->getWhere(['refund_order_id' => $id]);
        $form = Elm::createForm(Route::buildUrl('merchantStoreRefundOrderSwitchStatus', ['id' => $id])->build());
        $mer = app()->make(MerchantRepository::class)->get($merId);
        if ($res['refund_type'] == 1) {
            $form->setRule([
                Elm::radio('status', '审核', -1)->setOptions([
                    ['value' => 1, 'label' => '同意'],
                    ['value' => -1, 'label' => '拒绝'],
                ])->control([
                    [
                        'value' => -1,
                        'rule' => [
                            Elm::input('fail_message', '拒绝原因')->required()
                        ]
                    ],
                ]),
            ]);
        }
        if ($res['refund_type'] == 2) {
            $form->setRule([
                Elm::radio('status', '审核', -1)->setOptions([
                    ['value' => 1, 'label' => '同意'],
                    ['value' => -1, 'label' => '拒绝'],
                ])->control([
                    [
                        'value' => 1,
                        'rule' => [
                            Elm::input('mer_delivery_user', '收货人', merchantConfig($res['mer_id'], 'mer_refund_user'))->value($mer['mer_name_spanish'])->required(),
                            Elm::input('mer_delivery_address', '收货地址', merchantConfig($res['mer_id'], 'mer_refund_address'))->value($mer['mer_address'])->required(),
                            Elm::input('phone', '手机号', merchantConfig($res['mer_id'], 'set_phone'))->value($mer['mer_phone'])->required(),
                        ]
                    ],
                    [
                        'value' => -1,
                        'rule' => [
                            Elm::input('fail_message', '拒绝原因')->required()
                        ]
                    ],
                ]),

            ]);
        }

        return $form->setTitle('退款审核');
    }

    /**
     * TODO 拒绝退款
     * @param $id
     * @param $data
     * @author Qinii
     * @day 2020-06-13
     */
    public function refuse($id, $data)
    {
        Db::transaction(function () use ($id, $data) {
            $res = $this->getWhere(['refund_order_id' => $id], '*', ['refundProduct.product']);
            $data['status_time'] = date('Y-m-d H:i:s');
            $this->getProductRefundNumber($res, -1);
            $this->dao->update($id, $data);
            $order = StoreOrder::where('order_id', $res->order_id)->lock(true)->find();
            if ($order && (int)$order->status === 14 && $order->refund_before_status !== null) {
                $order->status = (int)$order->refund_before_status;
                $order->save();
                app()->make(StoreOrderStatusRepository::class)->status(
                    $order->order_id,
                    'change',
                    '退款未通过，恢复订单状态'
                );
            }
            $tempData = ['tempCode' => 'ORDER_REFUND_NOTICE', 'id' => $id];
            Queue::push(SendTemplateMessageJob::class, $tempData);
            app()->make(StoreRefundStatusRepository::class)->status($id, 'refund_refuse', '订单退款已拒绝');
//            Queue::push(SendSmsJob::class, [
//                'tempId' => 'REFUND_FAIL_CODE',
//                'id' => $id
//            ]);
            YunxinSmsService::sendMessage('REFUND_FAIL_CODE',$id);
        });
    }


    /**
     * TODO 同意退款
     * @param $id
     * @param $data
     * @param $adminId
     * @author Qinii
     * @day 2020-06-13
     */
    public function agree(int $id, array $data, int $adminId)
    {
        //已退款金额
        $_refund_price = $this->checkRefundPrice($id);
        Db::transaction(function () use ($id, $data, $adminId, $_refund_price) {
            $res = $this->getWhere(['refund_order_id' => $id], '*', ['refundProduct.product']);
            $this->getProductRefundNumber($res, 1);
            //TODO 退款单同意退款
            $refund = $this->doRefundPrice($id, $_refund_price);
            $data['status'] = 3;

            app()->make(StoreRefundStatusRepository::class)->status($id, 'refund_price', '退款成功');
            $this->refundAfter($refund);
            /*
            if ($res['refund_type'] == 1) {
                //TODO 退款单同意退款
                $refund = $this->doRefundPrice($id, $_refund_price);
                $data['status'] = 3;
                app()->make(StoreRefundStatusRepository::class)->status($id, 'refund_price', '退款成功');
                $this->refundAfter($refund);
                YunxinSmsService::sendMessage('REFUND_SUCCESS_CODE',$id);
            }
            if ($res['refund_type'] == 2) {
                $data['status'] = 1;
                app()->make(StoreRefundStatusRepository::class)->status($id, 'refund_agree', '退款申请已通过，请将商品寄回');
                $tempData = ['tempCode' => 'ORDER_REFUND_NOTICE', 'id' => $id];
                Queue::push(SendTemplateMessageJob::class, $tempData);
                Queue::push(SendSmsJob::class, [
                    'tempId' => 'REFUND_SUCCESS_CODE',
                    'id' => $id
                ]);
                YunxinSmsService::sendMessage('REFUND_SUCCESS_CODE',$id);
            }
            */
            $data['status_time'] = date('Y-m-d H:i:s');
            $this->dao->update($id, $data);
        });
    }

    /**
     * @Author:Qinii
     * @Date: 2020/8/29
     * @param $res
     * @param $status
     * @return bool
     */
    public function getProductRefundNumber($res, $status)
    {
        /**
         * 1.同意退款
         *   1.1 仅退款
         *      1.1.1 是 , 如果退款数量 等于 购买数量 is_refund = 3 全退退款 不等于 is_refund = 2 部分退款
         *      1.1.2 否, is_refund = 1 退款中
         *   1.2 退款退货 is_refund = 1
         *
         * 2. 拒绝退款
         *   2.1 如果退款数量 等于 购买数量 返还可退款数 is_refund = 0
         *   2.2 商品总数小于可退数量 返还可退数 以商品数为准
         *   2.3 是否存在其他图款单,是 ,退款中 ,否, 部分退款
         */
        $refundId = $this->getRefundCount($res->order_id, $res['refund_order_id']);
        $make = app()->make(StoreRefundProductRepository::class);
        foreach ($res['refundProduct'] as $item) {
            $is_refund = $item->product->is_refund;
            if ($status == 1) { //同意
                if ($res['refund_type'] == 1) {
                    $is_refund = ($item->refund_num == $item->product->product_num) ? 3 : 2;
                }
            } else {  //拒绝
                $refund_num = $item->refund_num + $item->product->refund_num; //返还可退款数
                if ($item->product->product_num == $refund_num) $is_refund = 0;
                if ($item->product->product_num < $refund_num) $refund_num = $item->product->product_num;
                $item->product->refund_num = $refund_num;
            }
            if (!empty($refundId)) {
                $has = $make->getWhereCount([['refund_order_id', 'in', $refundId], ['order_product_id', '=', $item->product->order_product_id]]);
                if ($has) $is_refund = 1;
            }
            $item->product->is_refund = $is_refund;
            $item->product->save();
        }
        return true;
    }

    /**
     * 获取订单存在的未处理完成的退款单
     * @Author:Qinii
     * @Date: 2020/9/25
     * @param int $orderId
     * @param int|null $refundOrderId
     * @return array
     */
    public function getRefundCount(int $orderId, ?int $refundOrderId)
    {
        $where = [
            'type' => 1,
            'order_id' => $orderId,
        ];
        return $this->dao->search($where)->when($refundOrderId, function ($query) use ($refundOrderId) {
            $query->where('refund_order_id', '<>', $refundOrderId);
        })->column('refund_order_id');
    }

    public function refundGiveIntegral(StoreRefundOrder $refundOrder)
    {
        if ($refundOrder->refund_price > 0 && $refundOrder->order->pay_price > 0) {
            $userBillRepository = app()->make(UserBillRepository::class);
            $bill = $userBillRepository->getWhere(['category' => 'integral', 'type' => 'lock', 'link_id' => $refundOrder->order->group_order_id]);
            if ($bill && $bill->status != 1) {

                if ($refundOrder->order->status == -1) {
                    $number = bcsub($bill->number, $userBillRepository->refundIntegral($refundOrder->order->group_order_id, $bill->uid), 0);
                } else {
                    $number = bcmul(bcdiv($refundOrder['refund_price'], $refundOrder->order->pay_price, 3), $refundOrder->order->give_integral, 0);
                }
                if ($number <= 0) return;

                $userBillRepository->decBill($bill->uid, 'integral', 'refund_lock', [
                    'link_id' => $refundOrder->order->group_order_id,
                    'status' => 1,
                    'title' => '扣除赠送积分',
                    'number' => $number,
                    'mark' => '订单退款扣除赠送积分' . intval($number),
                    'balance' => $refundOrder->user->integral
                ]);
            }
        }
    }

    /**
     * @param StoreRefundOrder $refundOrder
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author xaboy
     * @day 2020/6/17
     */
    public function descBrokerage(StoreRefundOrder $refundOrder)
    {
        $userBillRepository = app()->make(UserBillRepository::class);
        $userRepository = app()->make(UserRepository::class);
        if ($refundOrder['extension_one'] > 0) {
            $bill = $userBillRepository->getWhere(['category' => 'brokerage', 'type' => 'order_one', 'link_id' => $refundOrder->order_id]);
            $refundOrder->order->extension_one = bcsub($refundOrder->order->extension_one, $refundOrder['extension_one'], 2);
            if ($bill && $bill->status != 1) {
                $userRepository->incBrokerage($bill->uid, $refundOrder['extension_one'], '-');
                $userBillRepository->decBill($bill->uid, 'brokerage', 'refund_one', [
                    'link_id' => $refundOrder->order_id,
                    'status' => 1,
                    'title' => '用户退款',
                    'number' => $refundOrder['extension_one'],
                    'mark' => '用户退款扣除推广佣金' . floatval($refundOrder['extension_one']),
                    'balance' => 0
                ]);
            }
            if (!$bill || $bill->status != 1) {
                app()->make(FinancialRecordRepository::class)->inc([
                    'order_id' => $refundOrder->refund_order_id,
                    'order_sn' => $refundOrder->refund_order_sn,
                    'user_info' => $bill ? $userRepository->getUsername($bill->uid) : '退还一级佣金',
                    'user_id' => $bill ? $bill->uid : 0,
                    'type' => 1,
                    'financial_type' => 'refund_brokerage_one',
                    'number' => $refundOrder['extension_one'],
                ], $refundOrder->mer_id);
            }
        }
        if ($refundOrder['extension_two'] > 0) {
            $bill = $userBillRepository->getWhere(['category' => 'brokerage', 'type' => 'order_two', 'link_id' => $refundOrder->order_id]);
            $refundOrder->order->extension_two = bcsub($refundOrder->order->extension_two, $refundOrder['extension_two'], 2);
            if ($bill && $bill->status != 1) {
                $userRepository->incBrokerage($bill->uid, $refundOrder['extension_two'], '-');
                $userBillRepository->decBill($bill->uid, 'brokerage', 'refund_two', [
                    'link_id' => $refundOrder->order_id,
                    'status' => 1,
                    'title' => '用户退款',
                    'number' => $refundOrder['extension_two'],
                    'mark' => '用户退款扣除推广佣金' . floatval($refundOrder['extension_two']),
                    'balance' => 0
                ]);
            }
            if (!$bill || $bill->status != 1) {
                app()->make(FinancialRecordRepository::class)->inc([
                    'order_id' => $refundOrder->refund_order_id,
                    'order_sn' => $refundOrder->refund_order_sn,
                    'user_info' => $bill ? $userRepository->getUsername($bill->uid) : '退还二级佣金',
                    'user_id' => $bill ? $bill->uid : 0,
                    'type' => 1,
                    'financial_type' => 'refund_brokerage_two',
                    'number' => $refundOrder['extension_two'],
                ], $refundOrder->mer_id);
            }
        }
        $refundOrder->order->save();
    }

    /**
     * //TODO 退款后
     * @param StoreRefundOrder $refundOrder
     * @author xaboy
     * @day 2020/6/17
     */
    public function refundAfter(StoreRefundOrder $refundOrder)
    {
        //返还库存
        $refundOrder->append(['refundProduct.product']);
        $productRepository = app()->make(ProductRepository::class);
        if ($refundOrder['refund_type'] == 2 || $refundOrder->order->status == 0 || $refundOrder->order->status == 9) {
            foreach ($refundOrder->refundProduct as $item) {
                $productRepository->orderProductIncStock($refundOrder->order, $item->product, $item->refund_num);
            }
        }
        $refundAll = app()->make(StoreOrderRepository::class)->checkRefundStatusById($refundOrder['order_id'], $refundOrder['refund_order_id']);
        if ($refundAll) {
            $refundOrder->order->status = -1;
        }
        $tempData = ['tempCode' => 'ORDER_REFUND_END', 'id' => $refundOrder->refund_order_id];
        Queue::push(SendTemplateMessageJob::class, $tempData);
        YunxinSmsService::sendMessage('REFUND_CONFORM_CODE', $refundOrder->refund_order_id);
        YunxinSmsService::sendMessage('REFUND_SUCCESS_CODE', $refundOrder->refund_order_id);
        $this->descBrokerage($refundOrder);
        $order = app()->make(StoreOrderDao::class)->getOrderOne($refundOrder['order_id']);
        /*
        //退还金额
        switch ($order->pay_type){
            case 7:
                //PayPal
                PayPalService::create()->returnMoney($order->payment_id, $order->deposit_price);
                break;
            case 8:
                //mercado
                MercadoService::cancel($order->payment_id, $order->deposit_price);
                break;
            case 10 :
                app()->make(Common::class)->stripeRefunds($order->payment_id, $order->deposit_price);
                break;
        }
        */
        app()->make(StoreOrderRepository::class)->editStatus($order->order_id, ['status'=> -1]);


        //退回积分
        if ($refundOrder->integral > 0) {
            $make = app()->make(UserRepository::class);
            $make->update($refundOrder->uid, ['integral' => Db::raw('integral+' . $refundOrder->integral)]);
            $userIntegral = $make->get($refundOrder->uid)->integral;
            $make1 = app()->make(UserBillRepository::class);
            $make1->incBill($refundOrder->uid, 'integral', 'refund', [
                'link_id' => $refundOrder->order_id,
                'status' => 1,
                'title' => '订单退款',
                'number' => $refundOrder->integral,
                'mark' => '订单退款,返还' . intval($refundOrder->integral) . '积分',
                'balance' => $userIntegral
            ]);
            $make1->incBill($refundOrder->uid, 'mer_integral', 'refund', [
                'link_id' => $refundOrder->order_id,
                'status' => 1,
                'title' => '订单退款',
                'number' => $refundOrder->integral,
                'mark' => '订单退款,返还' . intval($refundOrder->integral) . '积分',
                'balance' => $userIntegral,
                'mer_id' => $refundOrder->mer_id
            ]);
        }

        $influencerOrder = app()->make(InfluencerOrderRepository::class);
        $infOrder = $influencerOrder->idFind($refundOrder->order_id);
        if (!empty($infOrder)) {
            $influencerId = (int)($infOrder['influencer_id'] ?? 0);
            $link = null;
            if (!$influencerId && $infOrder['influencer_link_id']) {
                $link = app()->make(InfluencerLinkRepository::class)->idGet($infOrder['influencer_link_id']);
                $influencerId = (int)($link['influencer_id'] ?? 0);
            }
            if ($influencerId && $infOrder['settle_status'] == 2) {
                app()->make(InfluencerRepository::class)->frozenDec($influencerId,$infOrder['commission_money'],$infOrder['pay_price']);
                if ($infOrder['influencer_link_id']) {
                    app()->make(InfluencerLinkRepository::class)->linkDec($infOrder['influencer_link_id'],$infOrder['pay_price']);
                }
                $bill = app()->make(InfluencerBillRepository::class);
                $influencer = app()->make(InfluencerRepository::class)->idGet($influencerId);
                $balance = (float)$influencer['balance'] - $infOrder['commission_money'];
                $billData = [
                    'influencer_id' => $influencerId,
                    'type'      => 3,
                    'amount'    => $infOrder['commission_money'],
                    'balance'   => $balance,
                    'link_id'   => $refundOrder->order_id,
                    'create_time' => date('Y-m-d H:i:s')
                ];
                $bill->create($billData);
            } elseif ($influencerId && $infOrder['settle_status'] == 1) {
                app()->make(InfluencerRepository::class)->balanceDec($influencerId,$infOrder['commission_money'],$infOrder['pay_price'],$refundOrder->order_id);
                if ($infOrder['influencer_link_id']) {
                    app()->make(InfluencerLinkRepository::class)->linkDec($infOrder['influencer_link_id'],$infOrder['pay_price']);
                }
            }
            $influencerOrder->editStatus($refundOrder->order_id,['settle_status'=>3,'commission_money'=>0]);
        }

        //退还赠送积分
        $this->refundGiveIntegral($refundOrder);

        app()->make(FinancialRecordRepository::class)->dec([
            'order_id' => $refundOrder->refund_order_id,
            'order_sn' => $refundOrder->refund_order_sn,
            'user_info' => $refundOrder->user->nickname,
            'user_id' => $refundOrder->uid,
            'financial_type' => 'refund_order',
            'type' => 1,
            'number' => $refundOrder->refund_price,
        ], $refundOrder->mer_id);
    }

    public function getRefundMerPrice(StoreRefundOrder $refundOrder, $refundPrice = null)
    {
        if ($refundPrice === null) {
            $refundPrice = $refundOrder->refund_price;
            $extension_one = $refundOrder['extension_one'];
            $extension_two = $refundOrder['extension_two'];
        } else {
            $rate = bcdiv($refundPrice, $refundOrder->refund_price, 3);
            $extension_one = $refundOrder['extension_one'] > 0 ? bcmul($rate, $refundOrder['extension_one'], 2) : 0;
            $extension_two = $refundOrder['extension_two'] > 0 ? bcmul($rate, $refundOrder['extension_two'], 2) : 0;
        }
        $extension = bcadd($extension_one, $extension_two, 3);
        $commission_rate = ($refundOrder->order->commission_rate / 100);
        $_refundRate = 0;
        if ($refundOrder->order->commission_rate > 0) {
            $_refundRate = bcmul($commission_rate, bcsub($refundPrice, $extension, 2), 2);
        }
        return bcsub(bcsub($refundPrice, $extension, 2), $_refundRate, 2);
    }


    /**
     * TODO 退款单同意退款退货
     * @param $id
     * @param $admin
     * @author Qinii
     * @day 2020-06-13
     */
    public function adminRefund(int $id, $admin,$delivery_img = '',$refund_case = '',$final_audit = 0)
    {
        Db::transaction(function () use ($admin, $id,$delivery_img,$refund_case,$final_audit) {
            $data['status'] = 5;
            $data['status_time'] = date('Y-m-d H:i:s');
            if($delivery_img) $data['delivery_img'] = $delivery_img;
            if($refund_case) $data['refund_case'] = $refund_case;
            $data['final_audit'] = $final_audit;
            app()->make(StoreRefundStatusRepository::class)->status($id, 'sign_for', '确认收货' . ($admin ? '' : '[自动]'));
            $this->dao->update($id, $data);
            //$refund = $this->doRefundPrice($id, 0);
            //if ($refund) $this->refundAfter($refund);
        });
    }

    public function updRefundStatus($id, $status,$data = [])
    {
        Db::transaction(function () use ($status, $id,$data) {
            $data['status'] = $status;
            $data['status_time'] = date('Y-m-d H:i:s');
            $this->dao->update($id, $data);
        });
    }

    /**
     * TODO 退款操作
     * @param $id
     * @param $adminId
     * @return array|Model|null
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author Qinii
     * @day 2020-06-13
     */
    public function doRefundPrice($id, $refundPrice)
    {
        $res = $this->dao->getWhere(['refund_order_id' => $id], "*", ['order']);
        if (!$res->order) {
            $res->fail_message = '订单信息不全';
            $res->sataus = -1;
            $res->save();
            return;
        }
        if ($res->refund_price <= 0) return $res;

        if ($res->order->activity_type == 2) {
            $data = $this->getFinalOrder($res, $refundPrice);
        } else {
            if ($res->order->groupOrder->is_combine) {
                $data[] = [
                    'type' => 10,
                    'id' => $res->order->order_id,
                    'sn' => $res->order->groupOrder->group_order_sn,
                    'data' => $res->getCombineRefundParams()
                ];
            } else {
                $data[] = [
                    'type' => $res->order->pay_type,
                    'id' => $res->order->order_id,
                    'sn' => $res->order->groupOrder->group_order_sn,
                    'payment_id' => $res->order->payment_id,
                    'pay_price' => $res->order->pay_price,
                    'data' => [
                        'refund_id' => $res->refund_order_sn,
                        'pay_price' => $res->order->groupOrder->pay_price,
                        'refund_price' => $res->refund_price
                    ]
                ];
            }
        }
        $refundPriceAll = 0;
        $refundRate = 0;
        $totalExtension = bcadd($res['extension_one'], $res['extension_two'], 2);
        $_extension = 0;
        $i = count($data);
        foreach ($data as $datum => $item) {
            if ($item['data']['pay_price'] > 0 && $item['data']['refund_price'] > 0) {
                //0余额 1微信 2小程序
                $refundPrice = $this->getRefundMerPrice($res, $item['data']['refund_price']);

                if ($res->order->commission_rate > 0) {
                    $commission_rate = ($res->order->commission_rate / 100);

                    if ($datum == ($i - 1)) {
                        $extension = bcsub($totalExtension, $_extension, 2);
                    } else {
                        $extension = bcmul(bcdiv($item['data']['refund_price'], $res->refund_price, 2), $totalExtension, 2);
                        $_extension = bcadd($_extension, $extension, 2);
                    }
                    $_refundRate = bcmul($commission_rate, bcsub($item['data']['refund_price'], $extension, 2), 2);
                    $refundRate = bcadd($refundRate, $_refundRate, 2);
                }
                $refundPriceAll = bcadd($refundPriceAll, $refundPrice, 2);

                try {
                    $orderType = (isset($item['presell']) && $item['presell']) ? 'presell' : 'order';
                    $server = 1;
                    if ($item['type'] == 0) {
                        $this->refundBill($item, $res->uid, $id);
                        app()->make(MerchantRepository::class)->subLockMoney($res->mer_id, $orderType, $item['id'], $refundPrice);
                    } else {
                        //if ($item['type'] == 10) $server = WechatService::create()->combinePay()->payOrderRefund($item['sn'], $item['data']);
                        if (in_array($item['type'], [2])) $server = MiniProgramService::create()->payOrderRefund($item['sn'], $item['data']);
                        if (in_array($item['type'], [4, 5])) $server = AlipayService::create()->payOrderRefund($item['sn'], $item['data']);
                        if (in_array($item['type'], [1, 3, 6])) $server = WechatService::create()->payOrderRefund($item['sn'], $item['data']);
                        //信用卡退款
                        if ($item['type'] == 10) $server = app()->make(Common::class)->stripeRefunds($item['payment_id'],$item['pay_price']);
                        //mercado 退款
                        if ($item['type'] == 8){
                            $server = MercadoService::cancel($item['payment_id'],$item['pay_price']);
                            $fi = fopen('mercadoRefund.txt','a+');
                            fwrite($fi,date("Y-m-d H:i:s").' : '.$server. "\r\n");
                            fclose($fi);
                        }
                        //paypal 退款
                        if ($item['type'] == 7) $server = app()->make(PayPalService::class)->returnMoney($item['payment_id'],$item['pay_price']);

                        if ($item['type'] == 11) {
                            $make = app()->make(StoreOrderProfitsharingRepository::class);
                            if ($orderType === 'presell') {
                                $make->refundPresallPrice($res, $item['data']['refund_price'], $refundPrice);
                            } else {
                                $make->refundPrice($res, $item['data']['refund_price'], $refundPrice);
                            }
                        } else {
                            app()->make(MerchantRepository::class)->subLockMoney($res->mer_id, $orderType, $item['id'], $refundPrice);
                        }
                    }
                    if($server == false || $server == 'false'){
                        throw new ValidateException('payment '. $item['type'] .' error');
                    }
                } catch (Exception $e) {
                    throw new ValidateException($e->getMessage());
                }
            }
        }

        app()->make(FinancialRecordRepository::class)->inc([
            'order_id' => $res->refund_order_id,
            'order_sn' => $res->refund_order_sn,
            'user_info' => $res->user->nickname,
            'user_id' => $res->uid,
            'financial_type' => 'refund_true',
            'number' => $refundPriceAll,
            'type' => 1,
        ], $res->mer_id);

        app()->make(FinancialRecordRepository::class)->inc([
            'order_id' => $res->refund_order_id,
            'order_sn' => $res->refund_order_sn,
            'user_info' => $res->user->nickname,
            'user_id' => $res->uid,
            'type' => 1,
            'financial_type' => 'refund_charge',
            'number' => $refundRate,
        ], $res->mer_id);
        return $res;
    }


    /**
     * TODO 余额退款
     * @param $data
     * @param $uid
     * @param $id
     * @author Qinii
     * @day 2020-11-03
     */
    public function refundBill($data, $uid, $id)
    {
        try {
            $user = app()->make(UserRepository::class)->get($uid);
            $balance = bcadd($user->now_money, $data['data']['refund_price'], 2);
            $user->save(['now_money' => $balance]);

            app()->make(UserBillRepository::class)->incBill($uid, 'now_money', 'refund', [
                'link_id' => $id,
                'status' => 1,
                'title' => '退款增加余额',
                'number' => $data['data']['refund_price'],
                'mark' => '退款增加' . floatval($data['data']['refund_price']) . '余额，退款订单号:' . $data['sn'],
                'balance' => $balance
            ]);
        } catch (Exception $e) {
            throw new ValidateException('余额退款失败');
        }
    }

    public function express($ordertId)
    {
        $refundOrder = $this->dao->get($ordertId);
        return ExpressService::express($refundOrder->delivery_id, $refundOrder->delivery_name, $refundOrder->delivery_phone);
    }

    /**
     *  退款金额是否超过可退金额
     * @Author:Qinii
     * @Date: 2020/9/2
     * @param int $refundId
     * @return bool
     */
    public function checkRefundPrice(int $refundId)
    {
        $refund = $this->get($refundId);
        $order = app()->make(StoreOrderRepository::class)->get($refund['order_id']);
        $pay_price = $order['pay_price'];

        //预售
        if ($order['activity_type'] == 2) {
            $final_price = app()->make(PresellOrderRepository::class)->getSearch(['order_id' => $refund['order_id']])->value('pay_price');
            $pay_price = bcadd($pay_price, ($final_price ? $final_price : 0), 2);
        }

        //已退金额
        $refund_price = $this->dao->refundPirceByOrder([$refund['order_id']]);

        if (bccomp(bcsub($pay_price, $refund_price, 2), $refund['refund_price'], 2) == -1)
            throw new ValidateException('退款金额超出订单可退金额');

        return $refund_price;
    }

    public function getFinalOrder(StoreRefundOrder $res, $refundPrice)
    {
        /**
         * 1 已退款金额大于定金订单 直接退尾款订单
         * 2 已退款金额小于定金订单
         *   2.1  当前退款金额 大于剩余定金金额 退款两次
         *   2.2  当前退款金额 小于等于剩余定金金额 退款一次
         */
        $result = [];
        if (bccomp($res->order->pay_price, $refundPrice, 2) == -1) {
            $final = app()->make(PresellOrderRepository::class)->getSearch(['order_id' => $res['order_id']])->find();
            if($final->is_combine){
                $result[] = [
                    'type' =>  10,
                    'id' => $final->presell_order_id,
                    'sn' => $final['presell_order_sn'],
                    'presell' => 1,
                    'data' => [
                        'sub_mchid' => $res->merchant->sub_mchid,
                        'order_sn' => $res->order->order_sn,
                        'refund_order_sn' => $res->refund_order_sn,
                        'pay_price' => $res->order->pay_price,
                        'refund_price' => $res->refund_price,
                    ]
                ];
            }else {
                $result[] = [
                    'type' => $final->is_combine ? 10 : $final->pay_type,
                    'id' => $final->presell_order_id,
                    'sn' => $final['presell_order_sn'],
                    'data' => [
                        'refund_id' => $res->refund_order_sn,
                        'pay_price' => $res->order->pay_price,
                        'refund_price' => $res->refund_price
                    ]
                ];
            }
        } else {
            //定金金额 - 已退款金额 = 剩余定金
            $sub_order_price = bcsub($res->order->pay_price, $refundPrice, 2);
            //剩余定金于此次退款金额对比
            $sub_comp = bccomp($sub_order_price, $res->refund_price, 2);
            //定金订单
            if ($sub_comp == 1 || $sub_comp == 0) {
                if($res->order->groupOrder->is_combine){
                    $result[] = [
                        'type' =>  10,
                        'id' => $res->order->order_id,
                        'sn' => $res->order->order_sn,
                        'data' => $res->getCombineRefundParams()
                    ];
                }else {
                    $result[] = [
                        'type' => $res->order->pay_type,
                        'id' => $res->order->order_id,
                        'sn' => $res->order->groupOrder->group_order_sn,
                        'data' => [
                            'refund_id' => $res->refund_order_sn,
                            'pay_price' => $res->order->pay_price,
                            'refund_price' => $res->refund_price
                        ]
                    ];
                }
            }

            //两个分别计算
            if ($sub_comp == -1) {
                if($res->order->groupOrder->is_combine){
                    $data = $res->getCombineRefundParams();
                    $data['refund_price'] = $sub_order_price;
                    $result[] = [
                        'type' =>  10,
                        'id' => $res->order->order_id,
                        'sn' => $res->order->order_sn,
                        'data' => $data
                    ];
                }else{
                    $result[] = [
                        'type' => $res->order->pay_type,
                        'sn' => $res->order->groupOrder->group_order_sn,
                        'id' => $res->order->order_id,
                        'data' => [
                            'refund_id' => $res->refund_order_sn,
                            'pay_price' => $res->order->pay_price,
                            'refund_price' => $sub_order_price
                        ]
                    ];
                }

                $final = app()->make(PresellOrderRepository::class)->getSearch(['order_id' => $res['order_id']])->find();
                if($final->is_combine){
                    $result[] = [
                        'type' =>  10,
                        'id' => $final->presell_order_id,
                        'sn' => $final['presell_order_sn'],
                        'presell' => 1,
                        'data' => [
                            'sub_mchid' => $res->merchant->sub_mchid,
                            'order_sn' => $final['presell_order_sn'],
                            'refund_order_sn' => $res->refund_order_sn .'1',
                            'pay_price' => $final->pay_price,
                            'refund_price' => bcsub($res->refund_price, $sub_order_price, 2)
                        ]
                    ];
                }else {
                    $result[] = [
                        'type' => $final->is_combine ? 10 : $final->pay_type,
                        'id' => $final->presell_order_id,
                        'sn' => $final['presell_order_sn'].'1',
                        'data' => [
                            'refund_id' => $final['presell_order_sn'],
                            'pay_price' => $final->pay_price,
                            'refund_price' => bcsub($res->refund_price, $sub_order_price, 2)
                        ]
                    ];
                }
            }
        }
        return $result;
    }

    /**
     * TODO 订单自动退款
     * @param $id
     * @param int $refund_type
     * @param string $message
     * @author Qinii
     * @day 1/15/21
     */
    public function autoRefundOrder($id, $refund_type = 1, $message = '')
    {
        $order = app()->make(StoreOrderRepository::class)->get($id);
        if (!$order) return;
        if ($order->status == -1) return;
        if ($order['paid'] == 1) {
            //已支付
            $refund_make = app()->make(StoreRefundOrderRepository::class);
            $refund = $refund_make->createRefund($order, $refund_type, $message);
            $refund_make->agree($refund[$refund_make->getPk()], [], 0);
        } else {
            if (!$order->is_del) {
                app()->make(StoreOrderRepository::class)->delOrder($order, $message);
            }
        }
    }

    public function cancelOrder(int $orderId, int $merId = 0, array $refundAccount = [])
    {
        $result = Db::transaction(function () use ($orderId, $merId, $refundAccount) {
            $order = StoreOrder::where('order_id', $orderId)->lock(true)->find();
            if (!$order || $order->is_del || $order->is_system_del) {
                throw new ValidateException('订单不存在或已删除');
            }
            if ($merId && (int)$order->mer_id !== $merId) {
                throw new ValidateException('无权操作此订单');
            }
            if ((int)$order->status === 3) {
                throw new ValidateException('交易完成的订单不能取消');
            }
            if (in_array((int)$order->status, [-1, 14], true)) {
                throw new ValidateException('订单已退款或正在退款中');
            }

            if ((int)$order->paid === 0) {
                app()->make(StoreOrderRepository::class)->delOrder($order, '后台手动取消订单');
                return ['manual_refund' => false, 'message' => '未支付订单已取消'];
            }

            $pendingRefund = StoreRefundOrder::where('order_id', $orderId)
                ->whereIn('status', [0, 1, 2, 4, 5])
                ->lock(true)
                ->find();
            if ($pendingRefund) {
                throw new ValidateException('订单已有正在处理的退款单');
            }

            $paymentTypes = [(int)$order->pay_type];
            if ($order->final_payment_id || $order->final_pay_time) {
                $paymentTypes[] = (int)$order->final_pay_type;
            }
            if ($order->clearance_payment_id || $order->clearance_pay_time) {
                $paymentTypes[] = (int)$order->clearance_pay_type;
            }
            if ((int)$order->activity_type === 2) {
                $presellOrder = PresellOrder::where('order_id', $orderId)->find();
                if ($presellOrder && ((int)$presellOrder->paid > 0 || $presellOrder->payment_id)) {
                    $paymentTypes[] = (int)$presellOrder->pay_type;
                }
            }

            $manualRefund = (bool)array_intersect([9, 11, 12, 13], $paymentTypes);
            $isSpei = in_array(9, $paymentTypes, true);
            if ($isSpei) {
                foreach (['bank_name', 'bank_account', 'account_key', 'account_name'] as $field) {
                    $refundAccount[$field] = trim((string)($refundAccount[$field] ?? ''));
                    if ($refundAccount[$field] === '') {
                        throw new ValidateException('SPEI退款请填写银行、账号/CLABE和收款人资料');
                    }
                }
            }

            $refund = $this->createRefund($order, 1, '后台取消订单');
            if ($isSpei) {
                foreach (['bank_name', 'bank_account', 'account_key', 'account_name'] as $field) {
                    $refund->{$field} = $refundAccount[$field];
                }
                $refund->status = 4;
                $refund->status_time = date('Y-m-d H:i:s');
                $refund->save();
            }

            if ($manualRefund) {
                $order->refund_before_status = $order->status;
                $order->status = 14;
                $order->refund_type = 1;
                $order->refund_cause = $isSpei
                    ? '后台取消订单，等待平台审核'
                    : '后台取消订单，等待人工退款';
                $order->apply_refund_time = date('Y-m-d H:i:s');
                $order->save();
                app()->make(StoreOrderStatusRepository::class)->status(
                    $orderId,
                    'change',
                    $isSpei
                        ? 'SPEI仅退款单已提交平台审核'
                        : '订单取消退款已提交，等待人工退款'
                );
                $this->applyRefundAfter($refund, $order);

                return [
                    'manual_refund' => true,
                    'message' => $isSpei
                        ? 'SPEI仅退款单已直接提交平台审核'
                        : '已提交人工退款，请完成原支付渠道退款后在退款管理中确认',
                ];
            }

            $this->agree((int)$refund->refund_order_id, [], 0);
            return ['manual_refund' => false, 'message' => '订单已取消并完成原路退款'];
        });
        YunxinSmsService::sendMessage('REFUND_ORDER_ADMIN', $orderId);
        return $result;
    }

    public function influencerCount(array $where)
    {
        $query = $this->dao->search($where)->field('SUM(refund_price) as refund_price,count(refund_order_id) as refund_number,create_time');
        return $query->find();
    }

    public function sesafreseAutoRefundOrder($id, $refund_type = 1, $message = '')
    {
        $order = app()->make(StoreOrderRepository::class)->get($id);
        if (!$order) return;
        if ($order->status == -1) return;
        if ($order['paid'] == 1) {
            //已支付
            $refund_make = app()->make(StoreRefundOrderRepository::class);
            $refund = $refund_make->createRefund($order, $refund_type, $message);
            $refund_make->agree($refund[$refund_make->getPk()], [], 0);
        } else {
            if (!$order->is_del) {
                app()->make(StoreOrderRepository::class)->delOrder($order, $message);
                $a = 'removeRefundOrder';
                $b = 'calcOrder';
                $c = 'onlineOrderRefund';
            }
        }
    }

    public function fqSesafreseRefundOrder($order_id,$order_type,$remark = ''){
        $order = app()->make(StoreOrderRepository::class)->get($order_id);
        if(empty(!$order)) return;
        if($order['status'] == 2) return;
        if($order['paid'] == 2){
            $refund = app()->make(StoreRefundOrder::class);
            $refund_make = $refund->createRefund($order,$order_type,$remark);
            $refund_make->agree($refund[$refund_make->getPk()],[],0);
        }elseif ($order['paid'] == 0){
            app()->make(StoreOrderRepository::class)->delOrder($order,$remark);
        }
        $field = 'SUM(refund_price) as refund_price,count(refund_order_id) as refund_number,create_time';
        return $refund->where('order_id',$order_id)->field($field);
    }
}
