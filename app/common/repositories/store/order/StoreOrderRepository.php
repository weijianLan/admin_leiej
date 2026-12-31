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
use app\common\model\store\order\StoreGroupOrder;
use app\common\model\store\order\StoreOrder;
use app\common\model\store\order\StoreOrderOffline;
use app\common\model\store\order\StoreOrderQualityInfo;
use app\common\model\store\product\ProductAttrValue;
use app\common\model\store\shipping\ExpressMoney;
use app\common\model\user\User;
use app\common\repositories\BaseRepository;
use app\common\repositories\store\coupon\StoreCouponRepository;
use app\common\repositories\store\coupon\StoreCouponUserRepository;
use app\common\repositories\store\MerchantTakeRepository;
use app\common\repositories\store\product\ProductAssistSetRepository;
use app\common\repositories\store\product\ProductAssistSkuRepository;
use app\common\repositories\store\product\ProductAttrValueRepository;
use app\common\repositories\store\product\ProductCopyRepository;
use app\common\repositories\store\product\ProductGroupBuyingRepository;
use app\common\repositories\store\product\ProductGroupSkuRepository;
use app\common\repositories\store\product\ProductPresellSkuRepository;
use app\common\repositories\store\product\ProductRepository;
use app\common\repositories\store\shipping\ExpressRepository;
use app\common\repositories\store\shipping\InfluencerBillRepository;
use app\common\repositories\store\shipping\InfluencerLinkRepository;
use app\common\repositories\store\shipping\InfluencerOrderRepository;
use app\common\repositories\store\shipping\InfluencerRepository;
use app\common\repositories\store\shipping\OnlineCommissionRepository;
use app\common\repositories\store\shipping\OnlineLinkRepository;
use app\common\repositories\store\shipping\OnlineRepository;
use app\common\repositories\store\StoreSeckillActiveRepository;
use app\common\repositories\system\attachment\AttachmentRepository;
use app\common\repositories\system\merchant\FinancialRecordRepository;
use app\common\repositories\system\merchant\MerchantRepository;
use app\common\repositories\system\serve\ServeDumpRepository;
use app\common\repositories\system\sms\SystemExchangeRateRepository;
use app\common\repositories\user\UserAddressRepository;
use app\common\repositories\user\UserBillRepository;
use app\common\repositories\user\UserBrokerageRepository;
use app\common\repositories\user\UserMerchantRepository;
use app\common\repositories\user\UserRepository;
use app\common\repositories\user\UserVisitRepository;
use app\controller\api\Common;
use app\controller\pc\Auth;
use crmeb\jobs\PayGiveCouponJob;
use crmeb\jobs\SendSmsJob;
use crmeb\jobs\SendTemplateMessageJob;
use crmeb\jobs\UserBrokerageLevelJob;
use crmeb\services\AlibabaSms;
use crmeb\services\CombinePayService;
use crmeb\services\CrmebServeServices;
use crmeb\services\ExpressService;
use crmeb\services\PayPalService;
use crmeb\services\PayService;
use crmeb\services\PhpMailerService;
use crmeb\services\QrcodeService;
use crmeb\services\printer\Printer;
use crmeb\services\SpreadsheetExcelService;
use crmeb\services\SwooleTaskService;
use crmeb\services\YunxinSmsService;
use Exception;
use FormBuilder\Driver\CustomComponent;
use FormBuilder\Exception\FormBuilderException;
use FormBuilder\Factory\Elm;
use FormBuilder\Form;
use Swoole\Coroutine\Redis;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\Log;
use think\facade\Queue;
use think\facade\Route;
use think\Model;

/**
 * Class StoreOrderRepository
 * @package app\common\repositories\store\order
 * @author xaboy
 * @day 2020/6/9
 * @mixin StoreOrderDao
 */
class StoreOrderRepository extends BaseRepository
{
    /**
     * 支付类型
     */
    const PAY_TYPE = ['balance', 'weixin', '未支付', 'h5', 'alipay', 'alipayQr', 'weixinQr', 'paypalQr', 'Mercado', 'offline','Visa','OXXO','GooglePay','ApplePay'];
    const PAY_TYPE_A = [0=>'balance', 1=>'weixin', 2=>'未选择', 3=>'h5', 4=>'alipay', 5=>'alipayQr', 6=>'weixinQr', 7=>'Paypal', 8=>'Mercado Pago', 9=>'Transferencia SPEI',10=>'VISA&MASTER',11=>'OXXO',12=>'GooglePay',13=>'ApplePay'];
    const PAY_TYPE_B = [0=>'balance', 7=>'Paypal', 8=>'Mercado Pago', 9=>'Transferencia SPEI',10=>'VISA&MASTER',11=>'OXXO',12=>'GooglePay',13=>'ApplePay'];

    /**
     * StoreOrderRepository constructor.
     * @param StoreOrderDao $dao
     */
    public function __construct(StoreOrderDao $dao)
    {
        $this->dao = $dao;
    }

    private function calculateInfluencerCommission(array $cartLines, float $commissionBase, float $fallbackRate, array $productRates): array
    {
        $cartBase = 0;
        $commissionMoney = 0;

        foreach ($cartLines as $cart) {
            $lineBase = max(0, (float)($cart['true_price'] ?? 0));
            if ($lineBase <= 0) {
                continue;
            }

            $productId = (int)($cart['product_id'] ?? 0);
            $rate = array_key_exists($productId, $productRates)
                ? (float)$productRates[$productId]
                : $fallbackRate;
            $cartBase += $lineBase;
            $commissionMoney += $lineBase * ($rate / 100);
        }

        if ($cartBase > 0 && $commissionBase > 0) {
            $commissionMoney *= $commissionBase / $cartBase;
            $commissionRate = $commissionMoney / $commissionBase * 100;
        } else {
            $commissionRate = $fallbackRate;
            $commissionMoney = $commissionBase * ($fallbackRate / 100);
        }

        return [
            'commission_rate' => $commissionRate,
            'commission_money' => $commissionMoney
        ];
    }

    public function createPresellOrder(User $user, int $pay_type, array $cartId, int $addressId, array $coupons, array $takes, array $mark, array $receipt_data)
    {
        $uid = $user->uid;
        $couponUserRepository = app()->make(StoreCouponUserRepository::class);
        foreach ($coupons as $merId => $coupon) {
            if (!is_array($coupon)) {
                unset($coupons[$merId]);
                continue;
            }
            $storeCoupon = $coupon['store'] ?? ($coupon['store'] = 0);
            $productCoupon = array_unique($coupon['product'] ?? ($coupon['product'] = []));
            $_coupons = $storeCoupon ? array_merge($productCoupon, [$storeCoupon]) : $productCoupon;
            if (!count($_coupons)) {
                unset($coupons[$merId]);
                continue;
            }
            if (count($couponUserRepository->validIntersection($merId, $uid, $_coupons)) != count($_coupons))
                throw new ValidateException('请选择正确的优惠券');
        }
        $order = $this->cartIdByOrderInfo($uid, $takes, $cartId, $addressId, 1, $coupons);
        if ($order['status'] == 'noDeliver')
            throw new ValidateException('部分商品不支持该区域');
        if (!$order['address']) throw new ValidateException('请选择正确的收货地址');

        $cartInfo = $order['order'][0];
        $address = $order['address'];

        if (in_array($cartInfo['mer_id'], $takes)) {
            if (!$cartInfo['take']['mer_take_status']) {
                throw new ValidateException('该店铺不支持到店自提');
            }
            $cartInfo['order']['pay_price'] = max(bcsub($cartInfo['order']['pay_price'], $cartInfo['order']['postage_price'], 2), 0);
            $cartInfo['order']['postage_price'] = 0;
        }

        $cost = 0;
        $totalNum = 0;
        $giveCouponIds = [];
        $total_extension_one = 0;
        $total_extension_two = 0;
        $useCoupon = [];
        $isSelfBuy = $user->is_promoter && systemConfig('extension_self') ? 1 : 0;
        if ($isSelfBuy) {
            $spreadUid = $user->uid;
            $topUid = $user->valid_spread_uid;
        } else {
            $spreadUid = $user->valid_spread_uid;
            $topUid = $user->valid_top_uid;
        }
        $ex = systemConfig('extension_status');
        foreach ($cartInfo['list'] as $cart) {
            $totalNum += $cart['cart_num'];
            $giveCouponIds = array_merge($giveCouponIds, $cart['product']['give_coupon_ids']);
            $cost = bcadd(bcmul($cart['productPresellAttr']['cost'], $cart['cart_num'], 2), $cost, 2);

            if ($ex) {
                if ($spreadUid && $cart['productPresellAttr']['bc_extension_one'] > 0)
                    $total_extension_one = bcadd($total_extension_one, bcmul($cart['cart_num'], $cart['productPresellAttr']['bc_extension_one'], 2), 2);
                if ($topUid && $cart['productPresellAttr']['bc_extension_two'] > 0)
                    $total_extension_two = bcadd($total_extension_two, bcmul($cart['cart_num'], $cart['productPresellAttr']['bc_extension_two'], 2), 2);
            }
        }

        foreach ($cartInfo['coupon'] as $coupon) {
            if (isset($coupon['checked']) && $coupon['checked']) $useCoupon[] = $coupon['coupon_user_id'];
        }

        $merchantRepository = app()->make(MerchantRepository::class);
        $order = [
            'commission_rate' => (float)$merchantRepository->get($cartInfo['mer_id'])->mer_commission_rate,
            'order_type' => in_array($cartInfo['mer_id'], $takes) == 1 ? 1 : 0,
            'extension_one' => $total_extension_one,
            'extension_two' => $total_extension_two,
            'orderInfo' => $cartInfo['order'],
            'cartInfo' => $cartInfo['list'],
            'order_sn' => $this->getNewOrderId(2),
            'uid' => $uid,
            'is_selfbuy' => $isSelfBuy,
            'real_name' => $address['last_name'] . ' ' . $address['real_name'],
            'user_phone' => $address['phone'],
            'user_address' =>$address['street'] . '--' . $address['external_number'] . '--' . $address['detail'] . '--' . $address['district'] . '--' . $address['post_code'] . '--' . $address['state'] . '--'  . $address['city'],
            'cart_id' => implode(',', array_column($cartInfo['list'], 'cart_id')),
            'total_num' => $cartInfo['order']['total_num'],
            'total_price' => $cartInfo['order']['total_price'],
            'total_postage' => $cartInfo['order']['postage_price'],
            'pay_postage' => $cartInfo['order']['postage_price'],
            'pay_price' => $cartInfo['order']['pay_price'],
            'activity_type' => 2,
            'mer_id' => $cartInfo['mer_id'],
            'cost' => $cost,
            'coupon_id' => implode(',', $useCoupon),
            'mark' => $mark[$cartInfo['mer_id']] ?? '',
            'coupon_price' => $cartInfo['order']['coupon_price'] > $cartInfo['order']['total_price'] ? $cartInfo['order']['total_price'] : $cartInfo['order']['coupon_price'],
            'pay_type' => $pay_type
        ];

        $groupOrder = [
            'uid' => $uid,
            'group_order_sn' => $this->getNewOrderId(2),
            'total_postage' => $order['total_postage'],
            'total_price' => $order['total_price'],
            'total_num' => $totalNum,
            'real_name' => $address['last_name'] . ' ' . $address['real_name'],
            'user_phone' => $address['phone'],
            'user_address' => $address['street'] . '--' . $address['external_number'] . '--' . $address['detail'] . '--' . $address['district'] . '--' . $address['post_code'] . '--' . $address['state'] . '--'  . $address['city'],
            'pay_price' => $order['pay_price'],
            'coupon_price' => $order['coupon_price'],
            'pay_postage' => $order['total_postage'],
            'cost' => $cost,
            'pay_type' => $pay_type,
            'give_coupon_ids' => $giveCouponIds
        ];

        $storeGroupOrderRepository = app()->make(StoreGroupOrderRepository::class);
        $storeCartRepository = app()->make(StoreCartRepository::class);
        $attrValueRepository = app()->make(ProductAttrValueRepository::class);
        $productRepository = app()->make(ProductRepository::class);
        $storeOrderProductRepository = app()->make(StoreOrderProductRepository::class);
        $productPresellSkuRepository = app()->make(ProductPresellSkuRepository::class);

        $group = Db::transaction(function () use ($receipt_data, $topUid, $spreadUid, $uid, $cartInfo, $useCoupon, $order, $productPresellSkuRepository, $couponUserRepository, $storeOrderProductRepository, $productRepository, $attrValueRepository, $storeCartRepository, $storeGroupOrderRepository, $groupOrder) {
            $cart = $cartInfo['list'][0];
            try {
                $productPresellSkuRepository->descStock($cart['productPresellAttr']['product_presell_id'], $cart['productPresellAttr']['unique'], $cart['cart_num']);
                $attrValueRepository->descStock($cart['productAttr']['product_id'], $cart['productAttr']['unique'], $cart['cart_num']);
                $productRepository->descStock($cart['product']['product_id'], $cart['cart_num']);
            } catch (Exception $e) {
                throw new ValidateException('库存不足');
            }

            //修改购物车状态
            $storeCartRepository->update($cart['cart_id'], [
                'is_pay' => 1
            ]);

            if (count($useCoupon)) {
                //使用优惠券
                $couponUserRepository->updates($useCoupon, [
                    'use_time' => date('Y-m-d H:i:s'),
                    'status' => 1
                ]);
            }
            $groupOrder = $storeGroupOrderRepository->create($groupOrder);
            $order['group_order_id'] = $groupOrder->group_order_id;
            $_order = $this->dao->create($order);
            $orderStatus = [
                'order_id' => $_order->order_id,
                'change_message' => '订单生成',
                'change_type' => 'create'
            ];

            $finalPrice = max(bcsub($cartInfo['order']['final_price'], $cartInfo['order']['coupon_price'], 2), 0);

            $allFinalPrice = $order['order_type'] ? $finalPrice : bcadd($finalPrice, $order['pay_postage'], 2);

            if ($cart['productPresell']['presell_type'] == 1) {
                $productPrice = bcsub($cartInfo['order']['pay_price'], $order['pay_postage'], 2);
            } else {
                $productPrice = bcadd($cartInfo['order']['pay_price'], $finalPrice, 2);
            }

            if (isset($receipt_data[$_order['mer_id']])) {
                app()->make(StoreOrderReceiptRepository::class)->add($receipt_data[$_order['mer_id']], $_order, $productPrice);
            }

            $orderProduct = [
                'order_id' => $_order->order_id,
                'cart_id' => $cart['cart_id'],
                'uid' => $uid,
                'product_id' => $cart['product_id'],
                'product_price' => $productPrice,
                'extension_one' => $spreadUid ? $cart['productPresellAttr']['bc_extension_one'] : 0,
                'extension_two' => $topUid ? $cart['productPresellAttr']['bc_extension_two'] : 0,
                'product_sku' => $cart['productAttr']['unique'],
                'product_num' => $cart['cart_num'],
                'product_type' => $cart['product_type'],
                'activity_id' => $cart['source_id'],
                'refund_num' => $cart['cart_num'],
                'cart_info' => json_encode([
                    'product' => $cart['product'],
                    'productAttr' => $cart['productAttr'],
                    'productPresell' => $cart['productPresell'],
                    'productPresellAttr' => $cart['productPresellAttr'],
                    'product_type' => $cart['product_type'],
                ])
            ];
            if ($cart['productPresell']['presell_type'] == 2) {
                $presellOrderRepository = app()->make(PresellOrderRepository::class);
                $presellOrderRepository->create([
                    'uid' => $uid,
                    'order_id' => $_order->order_id,
                    'mer_id' => $_order->mer_id,
                    'final_start_time' => $cart['productPresell']['final_start_time'],
                    'final_end_time' => $cart['productPresell']['final_end_time'],
                    'pay_price' => $allFinalPrice,
                    'presell_order_sn' => $presellOrderRepository->getNewOrderId()
                ]);
            }
            app()->make(ProductPresellSkuRepository::class)->incCount($cart['source_id'], $cart['productAttr']['unique'], 'one_take');
            $storeOrderStatusRepository = app()->make(StoreOrderStatusRepository::class);
            $userMerchantRepository = app()->make(UserMerchantRepository::class);
            $userMerchantRepository->getInfo($uid, $order['mer_id']);
            app()->make(MerchantRepository::class)->incSales($order['mer_id'], $order['total_num']);
            $storeOrderStatusRepository->create($orderStatus);
            $storeOrderProductRepository->create($orderProduct);
            return $groupOrder;
        });
        queue::push(SendTemplateMessageJob::class, ['tempCode' => 'ORDER_CREATE', 'id' => $group->group_order_id]);
        return $group;
    }

    /**
     * @param User $user
     * @param int $pay_type
     * @param array $cartId
     * @param int $addressId
     * @param array $coupons
     * @param array $takes
     * @param array $mark
     * @param array $receipt_data
     * @return mixed
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author xaboy
     * @day 2020/11/2
     */
    public function createOrder(User $user, int $pay_type, array $cartId, int $addressId, array $coupons, array $takes, array $mark, array $receipt_data)
    {
        $uid = $user->uid;
        $couponUserRepository = app()->make(StoreCouponUserRepository::class);
        foreach ($coupons as $merId => $coupon) {
            if (!is_array($coupon)) {
                unset($coupons[$merId]);
                continue;
            }
            $storeCoupon = $coupon['store'] ?? ($coupon['store'] = 0);
            $productCoupon = array_unique($coupon['product'] ?? ($coupon['product'] = []));
            $_coupons = $storeCoupon ? array_merge($productCoupon, [$storeCoupon]) : $productCoupon;
            if (!count($_coupons)) {
                unset($coupons[$merId]);
                continue;
            }
            if (count($couponUserRepository->validIntersection($merId, $uid, $_coupons)) != count($_coupons))
                throw new ValidateException('请选择正确的优惠券');
        }
        $order = $this->cartIdByOrderInfo($uid, $takes, $cartId, $addressId, false);
        if ($order['status'] == 'noDeliver')
            throw new ValidateException('部分商品不支持该区域');
        if (!$order['address']) throw new ValidateException('请选择正确的收货地址');
        if ($order['order_type'] == '2') throw new ValidateException('预售商品请单独购买');
        if ($order['order_type']) $coupons = [];
        $orderPrice = 0;
        $orderInfo = $order['order'];
        $address = $order['address'];
        $orderList = [];
        $totalPostage = 0;
        $totalPayPrice = 0;
        $totalCouponPrice = 0;
        $totalNum = 0;
        $totalCost = 0;
        $allUseCoupon = [];
        $productCouponList = [];
        $storeCouponList = [];
        $isSelfBuy = $user->is_promoter && systemConfig('extension_self') ? 1 : 0;
        if ($isSelfBuy) {
            $spreadUid = $user->uid;
            $topUid = $user->valid_spread_uid;
        } else {
            $spreadUid = $user->valid_spread_uid;
            $topUid = $user->valid_top_uid;
        }
        $giveCouponIds = [];
        $merchantRepository = app()->make(MerchantRepository::class);
        $ex = systemConfig('extension_status');

        foreach ($orderInfo as $k => $cartInfo) {

            if (in_array($cartInfo['mer_id'], $takes) && !$cartInfo['take']['mer_take_status'])
                throw new ValidateException('该店铺不支持到店自提');

            if (isset($receipt_data[$cartInfo['mer_id']]) && !$cartInfo['openReceipt'])
                throw new ValidateException('该店铺不支持开发票');

            $useCoupon = [];
            if (isset($coupons[$cartInfo['mer_id']])) {
                $coupon = $coupons[$cartInfo['mer_id']];
                if (count($coupon['product'])) {
                    foreach ($cartInfo['coupon'] as $_k => $_coupon) {
                        if (!$_coupon['coupon']['type']) continue;
                        if (in_array($_coupon['coupon_user_id'], $coupon['product'])) {
                            $productId = array_search($_coupon['coupon_user_id'], $coupon['product']);
                            if (!in_array($productId, array_column($_coupon['product'], 'product_id')))
                                throw new ValidateException('请选择正确的优惠券');
                            $useCoupon[] = $_coupon['coupon_user_id'];
                            unset($coupon['product'][$productId]);
                            $productCouponList[$productId] = [
                                'rate' => $cartInfo['order']['product_price'][$productId] > 0 ? bcdiv($_coupon['coupon_price'], $cartInfo['order']['product_price'][$productId], 4) : 1,
                                'coupon_price' => $_coupon['coupon_price'],
                                'price' => $cartInfo['order']['product_price'][$productId]
                            ];
                            $cartInfo['order']['pay_price'] = max(bcsub($cartInfo['order']['pay_price'], $_coupon['coupon_price'], 2), 0);
                            $cartInfo['order']['coupon_price'] = bcadd($cartInfo['order']['coupon_price'], $_coupon['coupon_price'], 2);
                        }
                    }
                    if (count($coupon['product'])) throw new ValidateException('请选择正确的优惠券');
                }
                if ($coupon['store']) {
                    $flag = false;
                    foreach ($cartInfo['coupon'] as $_coupon) {
                        if ($_coupon['coupon']['type']) continue;
                        if ($_coupon['coupon_user_id'] == $coupon['store']) {
                            $flag = true;
                            $useCoupon[] = $_coupon['coupon_user_id'];
                            $storeCouponList[$cartInfo['mer_id']] = [
                                'rate' => $cartInfo['order']['pay_price'] > 0 ? bcdiv($_coupon['coupon_price'], $cartInfo['order']['pay_price'], 4) : 1,
                                'coupon_price' => $_coupon['coupon_price'],
                                'price' => $cartInfo['order']['coupon_price']
                            ];
                            $cartInfo['order']['pay_price'] = max(bcsub($cartInfo['order']['pay_price'], $_coupon['coupon_price'], 2), 0);
                            $cartInfo['order']['coupon_price'] = bcadd($cartInfo['order']['coupon_price'], $_coupon['coupon_price'], 2);
                            break;
                        }
                    }
                    if (!$flag) throw new ValidateException('请选择正确的优惠券');
                }
            }
            $cost = 0;
            $total_extension_one = 0;
            $total_extension_two = 0;
            foreach ($cartInfo['list'] as $cart) {
                $totalNum += $cart['cart_num'];
                $giveCouponIds = array_merge($giveCouponIds, $cart['product']['give_coupon_ids']);
                $cost = bcadd(bcmul($cart['productAttr']['cost'], $cart['cart_num'], 2), $cost, 2);
                if ($ex && !$cart['product_type']) {
                    if ($spreadUid && $cart['productAttr']['bc_extension_one'] > 0)
                        $total_extension_one = bcadd($total_extension_one, bcmul($cart['cart_num'], $cart['productAttr']['bc_extension_one'], 2), 2);
                    if ($topUid && $cart['productAttr']['bc_extension_two'] > 0)
                        $total_extension_two = bcadd($total_extension_two, bcmul($cart['cart_num'], $cart['productAttr']['bc_extension_two'], 2), 2);
                }
            }
            if (in_array($cartInfo['mer_id'], $takes)) {
                $cartInfo['order']['pay_price'] = max(bcsub($cartInfo['order']['pay_price'], $cartInfo['order']['postage_price'], 2), 0);
                $cartInfo['order']['postage_price'] = 0;
            } else {
                $cartInfo['order']['pay_price'] = max($cartInfo['order']['pay_price'], $cartInfo['order']['postage_price']);
            }

            //TODO 生成订单

            $_order = [
                'activity_type' => $order['order_type'],
                'commission_rate' => (float)$merchantRepository->get($cartInfo['mer_id'])->mer_commission_rate,
                'order_type' => in_array($cartInfo['mer_id'], $takes) == 1 ? 1 : 0,
                'extension_one' => $total_extension_one,
                'extension_two' => $total_extension_two,
                'orderInfo' => $cartInfo['order'],
                'cartInfo' => $cartInfo['list'],
                'order_sn' => $this->getNewOrderId(1),
                'uid' => $uid,
                'is_selfbuy' => $isSelfBuy,
                'real_name' => $address['last_name'] . ' ' . $address['real_name'],
                'user_phone' => $address['phone'],
                'user_address' => $address['street'] . '--' . $address['external_number'] . '--' . $address['detail'] . '--' . $address['district'] . '--' . $address['post_code'] . '--' . $address['state'] . '--'  . $address['city'],
                'cart_id' => implode(',', array_column($cartInfo['list'], 'cart_id')),
                'total_num' => $cartInfo['order']['total_num'],
                'total_price' => $cartInfo['order']['total_price'],
                'total_postage' => $cartInfo['order']['postage_price'],
                'pay_postage' => $cartInfo['order']['postage_price'],
                'pay_price' => $cartInfo['order']['pay_price'],
                'mer_id' => $cartInfo['mer_id'],
                'cost' => $cost,
                'coupon_id' => implode(',', $useCoupon),
                'mark' => $mark[$cartInfo['mer_id']] ?? '',
                'coupon_price' => $cartInfo['order']['coupon_price'] > $cartInfo['order']['total_price'] ? $cartInfo['order']['total_price'] : $cartInfo['order']['coupon_price'],
                'pay_type' => $pay_type
            ];
            $allUseCoupon = array_merge($allUseCoupon, $useCoupon);
            $orderList[] = $_order;
            $orderInfo[$k] = $cartInfo;
            $orderPrice = bcadd($orderPrice, $_order['total_price'], 2);
            $totalPostage = bcadd($totalPostage, $_order['total_postage'], 2);
            $totalPayPrice = bcadd($totalPayPrice, $_order['pay_price'], 2);
            $totalCouponPrice = bcadd($totalCouponPrice, $_order['coupon_price'], 2);
            $totalCost = bcadd($totalCost, $cost, 2);
        }
        $groupOrder = [
            'uid' => $uid,
            'group_order_sn' => $this->getNewOrderId(2),
            'total_postage' => $totalPostage,
            'total_price' => $orderPrice,
            'total_num' => $totalNum,
            'real_name' => $address['last_name'] . ' ' . $address['real_name'],
            'user_phone' => $address['phone'],
            'user_address' => $address['street'] . '--' . $address['external_number'] . '--' . $address['detail'] . '--' . $address['district'] . '--' . $address['post_code'] . '--' . $address['state'] . '--'  . $address['city'],
            'pay_price' => $totalPayPrice,
            'coupon_price' => $totalCouponPrice,
            'pay_postage' => $totalPostage,
            'cost' => $totalCost,
            'pay_type' => $pay_type,
            'give_coupon_ids' => $giveCouponIds
        ];
        $storeGroupOrderRepository = app()->make(StoreGroupOrderRepository::class);
        $storeCartRepository = app()->make(StoreCartRepository::class);
        $attrValueRepository = app()->make(ProductAttrValueRepository::class);
        $productRepository = app()->make(ProductRepository::class);
        $storeOrderProductRepository = app()->make(StoreOrderProductRepository::class);

        $group = Db::transaction(function () use ($topUid, $spreadUid, $uid, $receipt_data, $productCouponList, $storeCouponList, $allUseCoupon, $couponUserRepository, $storeOrderProductRepository, $productRepository, $attrValueRepository, $storeCartRepository, $storeGroupOrderRepository, $groupOrder, $orderList, $orderInfo) {
            $cartIds = [];
            $uniqueList = [];
            //更新库存
            foreach ($orderInfo as $cartInfo) {
                $cartIds = array_merge($cartIds, array_column($cartInfo['list'], 'cart_id'));
                foreach ($cartInfo['list'] as $cart) {
                    if (!isset($uniqueList[$cart['productAttr']['product_id'] . $cart['productAttr']['unique']]))
                        $uniqueList[$cart['productAttr']['product_id'] . $cart['productAttr']['unique']] = true;
                    else
                        throw new ValidateException('购物车商品信息重复');

                    try {
                        if ($cart['product_type'] == '1') {
                            $attrValueRepository->descSkuStock($cart['product']['old_product_id'], $cart['productAttr']['sku'], $cart['cart_num']);
                            $productRepository->descStock($cart['product']['old_product_id'], $cart['cart_num']);
                        } else if ($cart['product_type'] == '3') {
                            app()->make(ProductAssistSkuRepository::class)->descStock($cart['productAssistAttr']['product_assist_id'], $cart['productAssistAttr']['unique'], $cart['cart_num']);
                            $productRepository->descStock($cart['product']['old_product_id'], $cart['cart_num']);
                            $attrValueRepository->descStock($cart['product']['old_product_id'], $cart['productAttr']['unique'], $cart['cart_num']);
                        } else if ($cart['product_type'] == '4') {
                            app()->make(ProductGroupSkuRepository::class)->descStock($cart['activeSku']['product_group_id'], $cart['activeSku']['unique'], $cart['cart_num']);
                            $productRepository->descStock($cart['product']['old_product_id'], $cart['cart_num']);
                            $attrValueRepository->descStock($cart['product']['old_product_id'], $cart['productAttr']['unique'], $cart['cart_num']);
                        } else {
                            $attrValueRepository->descStock($cart['productAttr']['product_id'], $cart['productAttr']['unique'], $cart['cart_num']);
                            $productRepository->descStock($cart['product']['product_id'], $cart['cart_num']);
                        }
                    } catch (Exception $e) {
                        throw new ValidateException('库存不足');
                    }
                }
            }
            //修改购物车状态
            $storeCartRepository->updates($cartIds, [
                'is_pay' => 1
            ]);
            //使用优惠券
            if (count($allUseCoupon)) {
                $couponUserRepository->updates($allUseCoupon, [
                    'use_time' => date('Y-m-d H:i:s'),
                    'status' => 1
                ]);
            }
            $groupOrder = $storeGroupOrderRepository->create($groupOrder);
            foreach ($orderList as $k => $order) {
                $orderList[$k]['group_order_id'] = $groupOrder->group_order_id;
            }
            $storeOrderStatusRepository = app()->make(StoreOrderStatusRepository::class);
            $orderProduct = [];
            $orderStatus = [];
            $userMerchantRepository = app()->make(UserMerchantRepository::class);
            foreach ($orderList as $order) {
                $cartInfo = $order['cartInfo'];
                $_orderInfo = $order['orderInfo'];
                unset($order['cartInfo'], $order['orderInfo']);
                $_order = $this->dao->create($order);
                if (isset($receipt_data[$_order['mer_id']])) {
                    app()->make(StoreOrderReceiptRepository::class)->add($receipt_data[$_order['mer_id']], $_order);
                }

                $orderStatus[] = [
                    'order_id' => $_order->order_id,
                    'change_message' => '订单生成',
                    'change_type' => 'create'
                ];

                foreach ($cartInfo as $k => $cart) {
                    $cartTotalPrice = bcmul($this->cartByPrice($cart), $cart['cart_num'], 2);
                    if (!$cart['product_type'] && $cartTotalPrice > 0 && isset($productCouponList[$cart['product_id']])) {
                        if ($productCouponList[$cart['product_id']]['rate'] >= 1) {
                            $cartTotalPrice = 0;
                        } else {
                            array_pop($_orderInfo['product_cart']);
                            if (!count($_orderInfo['product_cart'])) {
                                $cartTotalPrice = bcsub($cartTotalPrice, $productCouponList[$cart['product_id']]['coupon_price'], 2);
                            } else {
                                $couponPrice = bcmul($cartTotalPrice, $productCouponList[$cart['product_id']]['rate'], 2);
                                $cartTotalPrice = bcsub($cartTotalPrice, $couponPrice, 2);
                                $productCouponList[$cart['product_id']]['coupon_price'] = bcsub($productCouponList[$cart['product_id']]['coupon_price'], $couponPrice, 2);
                            }
                        }
                    }

                    if (!$cart['product_type'] && $cartTotalPrice > 0 && isset($storeCouponList[$order['mer_id']])) {
                        if ($storeCouponList[$order['mer_id']]['rate'] >= 1) {
                            $cartTotalPrice = 0;
                        } else {
                            if (count($cartInfo) == $k + 1) {
                                $cartTotalPrice = bcsub($cartTotalPrice, $storeCouponList[$order['mer_id']]['coupon_price'], 2);
                            } else {
                                $couponPrice = bcmul($cartTotalPrice, $storeCouponList[$order['mer_id']]['rate'], 2);
                                $cartTotalPrice = bcsub($cartTotalPrice, $couponPrice, 2);
                                $storeCouponList[$order['mer_id']]['coupon_price'] = bcsub($storeCouponList[$order['mer_id']]['coupon_price'], $couponPrice, 2);
                            }
                        }
                    }

                    $cartTotalPrice = max($cartTotalPrice, 0);

                    $info = [];
                    if ($cart['product_type'] == '3') {
                        $info = [
                            'productAssistAttr' => $cart['productAssistAttr'],
                            'productAssistSet' => $cart['productAssistSet'],
                        ];
                    } else if ($cart['product_type'] == '4') {
                        $info = [
                            'activeSku' => $cart['activeSku']
                        ];
                    }

                    $orderProduct[] = [
                        'order_id' => $_order->order_id,
                        'cart_id' => $cart['cart_id'],
                        'uid' => $uid,
                        'product_id' => $cart['product_id'],
                        'activity_id' => $cart['source'] >= 3 ? $cart['source_id'] : $cart['product_id'],
                        'product_price' => $cartTotalPrice,
                        'extension_one' => $spreadUid ? $cart['productAttr']['bc_extension_one'] : 0,
                        'extension_two' => $topUid ? $cart['productAttr']['bc_extension_two'] : 0,
                        'product_sku' => $cart['productAttr']['unique'],
                        'product_num' => $cart['cart_num'],
                        'refund_num' => $cart['cart_num'],
                        'product_type' => $cart['product_type'],
                        'cart_info' => json_encode([
                                'product' => $cart['product'],
                                'productAttr' => $cart['productAttr'],
                                'product_type' => $cart['product_type']
                            ] + $info)
                    ];
                }
                $userMerchantRepository->getInfo($uid, $order['mer_id']);
                app()->make(MerchantRepository::class)->incSales($order['mer_id'], $order['total_num']);
            }
            $storeOrderStatusRepository->insertAll($orderStatus);
            $storeOrderProductRepository->insertAll($orderProduct);
            return $groupOrder;
        });
        foreach ($orderInfo as $cartInfo) {
            foreach ($cartInfo['list'] as $cart) {
                if (($cart['productAttr']['stock'] - $cart['cart_num']) < (int)merchantConfig($cartInfo['mer_id'], 'mer_store_stock')) {
                    SwooleTaskService::merchant('notice', [
                        'type' => 'min_stock',
                        'data' => [
                            'title' => '库存不足',
                            'message' => $cart['product']['store_name'] . '(' . $cart['productAttr']['sku'] . ')库存不足',
                            'id' => $cart['product']['product_id']
                        ]
                    ], $cartInfo['mer_id']);
                }
            }
        }
        (new \think\facade\Queue)->push(SendTemplateMessageJob::class, ['tempCode' => 'ORDER_CREATE', 'id' => $group->group_order_id]);
        return $group;
    }

    /**
     * @param string $type
     * @param User $user
     * @param StoreGroupOrder $groupOrder
     * @param string $return_url
     * @param bool $isApp
     * @return mixed
     * @author xaboy
     * @day 2020/10/22
     */
    public function pay(string $type, User $user, $groupOrder, $return_url = '', $isApp = false)
    {

        if ($type === 'balance') {
            return $this->payBalance($user, $groupOrder);
        }

        if (in_array($type, ['weixin', 'alipay'], true) && $isApp) {
            $type .= 'App';
        }

        if (in_array($type, ['weixin', 'weixinApp', 'routine', 'h5', 'weixinQr'], true) && systemConfig('open_wx_combine')) {
            $service = new CombinePayService($type, $groupOrder->getCombinePayParams());
        } else {
            $service = new PayService($type, $groupOrder->getPayPalParams());
        }
        $product = isset($groupOrder['orderList'][0]['orderProduct'][0]['cart_info']['product']['store_name_spanish']) ? $groupOrder['orderList'][0]['orderProduct'][0]['cart_info']['product']['store_name_spanish'] : 'LEIEJ';
        $config = $service->pay($user,$product);
        return app('json')->status($type, $config + ['order_id' => $groupOrder['group_order_id']]);
    }

    /**
     * @param User $user
     * @param StoreGroupOrder $groupOrder
     * @return mixed
     * @author xaboy
     * @day 2020/6/9
     */
    public function payBalance(User $user, StoreGroupOrder $groupOrder)
    {
        $lang = get_multi_lang();

        if (!systemConfig('yue_pay_status')){
            if ($lang == 'chinese'){
                throw new ValidateException('未开启余额支付');
            }elseif ($lang == 'english'){
                throw new ValidateException('Balance payment not opened');
            }else{
                throw new ValidateException('Pago del saldo no abierto');
            }
        }

        $price = 0;
        //定金支付
        //本地购买支付全款
        if($groupOrder['order_class'] == 1) $groupOrder['deposit_price'] = $groupOrder['total_price'];
        if ($groupOrder['step'] == 1 && $user['now_money'] < $groupOrder['deposit_price']){
            if ($lang == 'chinese'){
                throw new ValidateException('对不起,您的余额不足' . floatval($groupOrder['deposit_price']));
            }elseif ($lang == 'english'){
                throw new ValidateException('Sorry, your balance is insufficient' . floatval($groupOrder['deposit_price']));
            }else{
                throw new ValidateException('Lo siento, su saldo es insuficiente.' . floatval($groupOrder['deposit_price']));
            }

        }

        //尾款物流支付
        if ($groupOrder['step'] == 3 && $user['now_money'] < ($groupOrder['final_price'] + $groupOrder['total_postage'])){
            if ($lang == 'chinese'){
                throw new ValidateException('对不起,您的余额不足' . floatval($groupOrder['final_price'] + $groupOrder['total_postage']));
            }elseif ($lang == 'english'){
                throw new ValidateException('Sorry, your balance is insufficient' . floatval($groupOrder['final_price'] + $groupOrder['total_postage']));
            }else{
                throw new ValidateException('Lo siento, su saldo es insuficiente.' . floatval($groupOrder['final_price'] + $groupOrder['total_postage']));
            }
        }

        //清关支付
        if ($groupOrder['step'] == 5 && $user['now_money'] < $groupOrder['clearance_price']){
            if ($lang == 'chinese'){
                throw new ValidateException('对不起,您的余额不足' . floatval($groupOrder['clearance_price']));
            }elseif ($lang == 'english'){
                throw new ValidateException('Sorry, your balance is insufficient' . floatval($groupOrder['clearance_price']));
            }else{
                throw new ValidateException('Lo siento, su saldo es insuficiente.' . floatval($groupOrder['clearance_price']));
            }
        }
        $title = [];
        if($groupOrder->order_class == 2) {
            if ($groupOrder->step == 1) {
                //定金
                $price = $groupOrder->deposit_price;
                $title['title'] = '(定金)';
                $title['title_english'] = '(earnest)';
                $title['title_spanish'] = '(depósito)';
            } elseif ($groupOrder->step == 3) {
                //物流和尾款
                $price = $groupOrder->final_price;
                $title['title'] = '(物流和尾款)';
                $title['title_english'] = '(Logistics and balance)';
                $title['title_spanish'] = '(Logística y equilibrio)';
            } elseif ($groupOrder->step == 5) {
                //清关费
                $price = $groupOrder->clearance_price;
                $title['title'] = '(清关费)';
                $title['title_english'] = '(customs clearance fee)';
                $title['title_spanish'] = '(Tasas de despacho de aduana)';
            }
        }else{
            $price = $groupOrder->deposit_price;
            $title['title'] = '';
            $title['title_english'] = '';
            $title['title_spanish'] = '';
        }
        Db::transaction(function () use ($user, $groupOrder,$price,$title) {
            $user->now_money = bcsub($user->now_money, $price, 2);
            $user->save();
            $userBillRepository = app()->make(UserBillRepository::class);
            $userBillRepository->decBill($user['uid'], 'now_money', 'pay_product', [
                'link_id' => $groupOrder['group_order_id'],
                'status' => 1,
                'title' => '购买商品'.$title['title'],
                'number' => $price,
                'mark' => '余额支付支付' . floatval($price) . '元购买商品',
                'balance' => $user->now_money,
                'title_english' => 'Purchase goods'.$title['title_english'],
                'title_spanish' => 'Comprar bienes'.$title['title_spanish'],
                'mark_english' => 'Balance payments are paid ￥ ' . floatval($price) . ' Purchase goods',
                'mark_spanish' => 'Los pagos de saldo se pagan ￥ ' . floatval($price) . ' Comprar bienes'
            ]);
            $this->paySuccess($groupOrder);
        });

        if ($lang == 'chinese'){
            $str = "余额支付成功";
        }elseif($lang == 'english'){
            $str = 'Balance payment succeeded';
        }else{
            $str = 'Saldo pagado con éxito';
        }
        return app('json')->status('success', $str, ['order_id' => $groupOrder['group_order_id']]);
    }

    public function changePayType(StoreGroupOrder $groupOrder, int $pay_type, $clearanceType,$payment_info = '')
    {
        if ($groupOrder->step == 1) {
            //定金支付类型
            Db::transaction(function () use ($groupOrder, $pay_type,$payment_info) {
                $groupOrder->pay_type = $pay_type;
                if($payment_info){
                    $groupOrder->payment_info = json_encode($payment_info);
                    $groupOrder->payment_info_time = date("Y-m-d H:i:s",strtotime("+7 days"));
                }
                foreach ($groupOrder->orderList as $order) {
                    $order->pay_type = $pay_type;
                    $order->pay_time = date("Y-m-d H:i:s");
                    $order->save();
                }
                $groupOrder->save();
            });
        } elseif ($groupOrder->step == 3) {
            //尾款物流支付类型
            Db::transaction(function () use ($groupOrder, $pay_type, $clearanceType) {
                $groupOrder->final_pay_type = $pay_type;
                foreach ($groupOrder->orderList as $order) {
                    $order->final_pay_type = $pay_type;
                    $order->clearance_type = $clearanceType;
                    $order->final_pay_time = date("Y-m-d H:i:s");
                    $order->save();
                }
                $groupOrder->save();
            });
        } elseif ($groupOrder->step == 5) {
            //清关支付方式
            Db::transaction(function () use ($groupOrder, $pay_type) {
                $groupOrder->clearance_pay_type = $pay_type;
                foreach ($groupOrder->orderList as $order) {
                    $order->clearance_pay_type = $pay_type;
                    $order->clearance_pay_time = date("Y-m-d H:i:s");
                    $order->save();
                }
                $groupOrder->save();
            });
        }
    }

    /**
     * @return string
     * @author xaboy
     * @day 2020/8/3
     */
    public function verifyCode()
    {
        $code = substr(uniqid('', true), 15) . substr(microtime(), 2, 8);
        if ($this->dao->existsWhere(['verify_code' => $code]))
            return $this->verifyCode();
        else
            return $code;
    }

    /**
     * //TODO 支付成功后
     *
     * @param StoreGroupOrder $groupOrder
     * @author xaboy
     * @day 2020/6/9
     */
    public function paySuccess(StoreGroupOrder $groupOrder, $is_combine = 0, $subOrders = [], $payment_id=null,$pay_type=null)
    {
        $groupOrder->append(['user']);
        //修改订单状态
        Db::transaction(function () use ($subOrders, $is_combine, $groupOrder, $payment_id,$pay_type) {
            $time = date('Y-m-d H:i:s');
            if($groupOrder->order_class == 2) {
                if ($groupOrder->step == 1) {
                    //定金支付成功
                    $groupOrder->step = 2;
                    $groupOrder->pay_time = $time;
                    $groupOrder->paid = 2;
                    $groupOrder->payment_id = $payment_id;
                } elseif ($groupOrder->step == 3) {
                    //物流和尾款支付成功
                    $groupOrder->step = 4;
                    $groupOrder->final_pay_time = $time;
                    $groupOrder->final_payment_id = $payment_id;
                } elseif ($groupOrder->step == 5) {
                    //清关费支付成功
                    //支付完成
                    $groupOrder->paid = 1;
                    $groupOrder->step = 6;
                    $groupOrder->clearance_pay_time = $time;
                    $groupOrder->clearance_payment_id = $payment_id;
                }
            }else{
                $groupOrder->paid = 1;
                $groupOrder->step = 6;
                $groupOrder->pay_time = $time;
                $groupOrder->payment_id = $payment_id;
                if($pay_type) $groupOrder->pay_type = $pay_type;
            }
            $groupOrder->is_combine = $is_combine;
            $orderStatus = [];
            $groupOrder->append(['orderList.orderProduct']);
            $flag = true;
            $finance = [];
            $profitsharing = [];
            $financialRecordRepository = app()->make(FinancialRecordRepository::class);
            $financeSn = $financialRecordRepository->getSn();
            $userMerchantRepository = app()->make(UserMerchantRepository::class);
            $storeOrderProfitsharingRepository = app()->make(StoreOrderProfitsharingRepository::class);
            $uid = $groupOrder->uid;
            $i = 1;
            $influencerOrder = app()->make(InfluencerOrderRepository::class);
            foreach ($groupOrder->orderList as $_k => $order) {
                if($order->order_class == 2) {
                    if ($order->step == 1) {
                        //定金支付成功
                        $order->step = 2;
                        $order->pay_time = $time;
                        $order->payment_id = $payment_id;
                        $order->paid = 2;
                        //支付完定金 生产中
                        $order->status = 6;
                        $orderStatus[] = [
                            'order_id' => $order->order_id,
                            'change_message' => '定金支付成功',
                            'change_type' => 'pay_success'
                        ];
                    } elseif ($order->step == 3) {
                        //物流和尾款支付成功
                        $order->step = 4;
                        $order->final_pay_time = $time;
                        $order->final_payment_id = $payment_id;

                        //物流尾款支付完 订单代发货
                        $order->status = 0;
                        $orderStatus[] = [
                            'order_id' => $order->order_id,
                            'change_message' => '尾款支付成功',
                            'change_type' => 'pay_success'
                        ];
                    } elseif ($order->step == 5) {
                        //清关费支付成功
                        $order->step = 6;
                        $order->clearance_pay_time = $time;
                        $order->clearance_payment_id = $payment_id;
                        //支付完成
                        $order->paid = 1;
                        //清关和物流支付成功 待收货
                        $order->status = 1;
                        $orderStatus[] = [
                            'order_id' => $order->order_id,
                            'change_message' => '清关支付成功',
                            'change_type' => 'pay_success'
                        ];
                    } else {
                        $orderStatus[] = [
                            'order_id' => $order->order_id,
                            'change_message' => '订单支付成功',
                            'change_type' => 'pay_success'
                        ];
                    }
                }else{
                    $order->step = 6;
                    $order->paid = 2;
                    $order->pay_time = $time;
                    $order->status = 0;
                    $order->payment_id = $payment_id;
                    if($pay_type) $order->pay_type = $pay_type;
                    $orderStatus[] = [
                        'order_id' => $order->order_id,
                        'change_message' => '订单支付成功',
                        'change_type' => 'pay_success'
                    ];
                }
                if (isset($subOrders[$order->order_sn])) {
                    $order->transaction_id = $subOrders[$order->order_sn]['transaction_id'];
                }
                $presell = false;
                //todo 等待付尾款
                if ($order->activity_type == 2) {
                    $_make = app()->make(ProductPresellSkuRepository::class);
                    if ($order->orderProduct[0]['cart_info']['productPresell']['presell_type'] == 2) {
                        $order->status = 10;
                        $presell = true;
                    } else {
                        $_make->incCount($order->orderProduct[0]['activity_id'], $order->orderProduct[0]['product_sku'], 'two_pay');
                    }
                    $_make->incCount($order->orderProduct[0]['activity_id'], $order->orderProduct[0]['product_sku'], 'one_pay');
                } else if ($order->activity_type == 4) {
                    $order->status = 9;
                    $order->save();
                    $group_buying_id = app()->make(ProductGroupBuyingRepository::class)->create(
                        $groupOrder->user,
                        $order->orderProduct[0]['cart_info']['activeSku']['product_group_id'],
                        $order->orderProduct[0]['activity_id'],
                        $order->order_id
                    );
                    $order->orderProduct[0]->activity_id = $group_buying_id;
                    $order->orderProduct[0]->save();
                } else if ($order->activity_type == 3) {
                    //更新助力状态
                    app()->make(ProductAssistSetRepository::class)->changStatus($order->orderProduct[0]['activity_id']);
                }
                if ($order->order_type == 1 && $order->status != 10) {
                    $order->verify_code = $this->verifyCode();
                }
                $order->save();
//                $orderStatus[] = [
//                    'order_id' => $order->order_id,
//                    'change_message' => '订单支付成功',
//                    'change_type' => 'pay_success'
//                ];

                //TODO 成为推广员
                foreach ($order->orderProduct as $product) {
                    if ($flag && $product['cart_info']['product']['is_gift_bag']) {
                        app()->make(UserRepository::class)->promoter($order->uid);
                        $flag = false;
                    }
                }

                $finance[] = [
                    'order_id' => $order->order_id,
                    'order_sn' => $order->order_sn,
                    'user_info' => $groupOrder->user->nickname,
                    'user_id' => $uid,
                    'financial_type' => $presell ? 'order_presell' : 'order',
                    'financial_pm' => 1,
                    'type' => $presell ? 2 : 1,
                    'number' => $order->pay_price,
                    'mer_id' => $order->mer_id,
                    'financial_record_sn' => $financeSn . ($i++)
                ];
                $infOrder = $influencerOrder->idFind($order->order_id);
                if ($infOrder) {
                    $influencerOrder->editStatus($order->order_id,['settle_status'=>2]);
                    $influencerId = (int)($infOrder['influencer_id'] ?? 0);
                    if (!$influencerId && $infOrder['influencer_link_id']) {
                        $link = app()->make(InfluencerLinkRepository::class)->idGet($infOrder['influencer_link_id']);
                        $influencerId = (int)($link['influencer_id'] ?? 0);
                    }
                    if ($influencerId) {
                        app()->make(InfluencerRepository::class)->frozenInc($influencerId,$infOrder['commission_money'],$infOrder['commission_base'],$infOrder['freight_amount'],$infOrder['pay_price']);
                        if ($infOrder['influencer_link_id']) {
                            app()->make(InfluencerLinkRepository::class)->linkInc($infOrder['influencer_link_id'],$infOrder['commission_money'],$infOrder['commission_base'],$infOrder['freight_amount'],$infOrder['pay_price']);
                        }
                    }
                }

                $_payPrice = bcsub($order->pay_price, bcadd($order['extension_one'], $order['extension_two'], 3), 2);
                if ($presell) {
                    if (isset($order->orderProduct[0]['cart_info']['presell_extension_one']) && $order->orderProduct[0]['cart_info']['presell_extension_one'] > 0) {
                        $_payPrice = bcadd($_payPrice, $order->orderProduct[0]['cart_info']['presell_extension_one'], 2);
                    }
                    if (isset($order->orderProduct[0]['cart_info']['presell_extension_two']) && $order->orderProduct[0]['cart_info']['presell_extension_two'] > 0) {
                        $_payPrice = bcadd($_payPrice, $order->orderProduct[0]['cart_info']['presell_extension_two'], 2);
                    }
                }

                $_order_rate = 0;

                if ($order['commission_rate'] > 0) {

                    $commission_rate = ($order['commission_rate'] / 100);

                    $_order_rate = bcmul($_payPrice, $commission_rate, 2);

                    $_payPrice = bcsub($_payPrice, $_order_rate, 2);
                }

                if (!$presell) {
                    if ($order['extension_one'] > 0) {
                        $finance[] = [
                            'order_id' => $order->order_id,
                            'order_sn' => $order->order_sn,
                            'user_info' => $groupOrder->user->nickname,
                            'user_id' => $uid,
                            'financial_type' => 'brokerage_one',
                            'financial_pm' => 0,
                            'type' => 1,
                            'number' => $order['extension_one'],
                            'mer_id' => $order->mer_id,
                            'financial_record_sn' => $financeSn . ($i++)
                        ];
                    }

                    if ($order['extension_two'] > 0) {
                        $finance[] = [
                            'order_id' => $order->order_id,
                            'order_sn' => $order->order_sn,
                            'user_info' => $groupOrder->user->nickname,
                            'user_id' => $uid,
                            'financial_type' => 'brokerage_two',
                            'financial_pm' => 0,
                            'type' => 1,
                            'number' => $order['extension_two'],
                            'mer_id' => $order->mer_id,
                            'financial_record_sn' => $financeSn . ($i++)
                        ];
                    }

                    if ($order['commission_rate'] > 0) {
                        $insert = [
                            'order_id' => $order->order_id,
                            'order_sn' => $order->order_sn,
                            'user_info' => $groupOrder->user->nickname,
                            'user_id' => $uid,
                            'financial_type' => 'order_charge',
                            'financial_pm' => 0,
                            'type' => 1
                        ];
                        if($order->step == 1){
                            $_order_rate = bcmul($order->pay_price, $commission_rate, 2);
                        }
                        if($order->step == 3){
                            $_order_rate = bcmul($order->final_price, $commission_rate, 2);
                        }
                        $insert['number'] = $_order_rate;
                        $insert['mer_id'] = $order->mer_id;
                        $insert['financial_record_sn'] = $financeSn . ($i++);
                        $finance[] = $insert;
                    }
                    $finance[] = [
                        'order_id' => $order->order_id,
                        'order_sn' => $order->order_sn,
                        'user_info' => $groupOrder->user->nickname,
                        'user_id' => $uid,
                        'financial_type' => 'order_true',
                        'financial_pm' => 0,
                        'type' => 2,
                        'number' => $_payPrice,
                        'mer_id' => $order->mer_id,
                        'financial_record_sn' => $financeSn . ($i++)
                    ];
                    if (!$is_combine) {
                        app()->make(MerchantRepository::class)->addLockMoney($order->mer_id, 'order', $order->order_id, $_payPrice);
//                        app()->make(MerchantRepository::class)->addMoney($order->mer_id, $_payPrice);
                    }
                }
                if ($is_combine) {
                    $profitsharing[] = [
                        'profitsharing_sn' => $storeOrderProfitsharingRepository->getOrderSn(),
                        'order_id' => $order->order_id,
                        'transaction_id' => $order->transaction_id ?? '',
                        'mer_id' => $order->mer_id,
                        'profitsharing_price' => $order->pay_price,
                        'profitsharing_mer_price' => $_payPrice,
                        'type' => 'order'
                    ];
                }
                $userMerchantRepository->updatePayTime($uid, $order->mer_id, $order->pay_price);
                SwooleTaskService::merchant('notice', [
                    'type' => 'new_order',
                    'data' => [
                        'title' => '新订单',
                        'message' => '您有一个新的订单',
                        'id' => $order->order_id
                    ]
                ], $order->mer_id);
                //自动打印订单
                $this->autoPrinter($order->order_id, $order->mer_id);
            }
            if ($groupOrder->user->spread_uid) {
                Queue::push(UserBrokerageLevelJob::class, ['uid' => $groupOrder->user->spread_uid, 'type' => 'spread_pay_num', 'inc' => 1]);
                Queue::push(UserBrokerageLevelJob::class, ['uid' => $groupOrder->user->spread_uid, 'type' => 'spread_money', 'inc' => $groupOrder->pay_price]);
            }
            app()->make(UserRepository::class)->update($groupOrder->uid, [
                'pay_count' => Db::raw('pay_count+' . count($groupOrder->orderList)),
                'pay_price' => Db::raw('pay_price+' . $groupOrder->pay_price),
            ]);
            $this->giveIntegral($groupOrder);
            if (count($profitsharing)) {
                $storeOrderProfitsharingRepository->insertAll($profitsharing);
            }
            $financialRecordRepository->insertAll($finance);

            app()->make(StoreOrderStatusRepository::class)->insertAll($orderStatus);
            if (count($groupOrder['give_coupon_ids']) > 0)
                $groupOrder['give_coupon_ids'] = app()->make(StoreCouponRepository::class)->getGiveCoupon($groupOrder['give_coupon_ids'])->column('coupon_id');
            $groupOrder->save();
        });

        if (count($groupOrder['give_coupon_ids']) > 0) {
            try {
                Queue::push(PayGiveCouponJob::class, ['ids' => $groupOrder['give_coupon_ids'], 'uid' => $groupOrder['uid']]);
            } catch (Exception $e) {
            }
        }
        //极兔下单
        if($groupOrder->express_id == 1){
            $common = app()->make(Common::class);
            $common->logisticsOrder($groupOrder);
        }

        queue::push(SendTemplateMessageJob::class, [
            'tempCode' => 'ORDER_PAY_SUCCESS',
            'id' => $groupOrder->group_order_id
        ]);
//        Queue::push(SendSmsJob::class, [
//            'tempId' => 'PAY_SUCCESS_CODE',
//            'id' => $groupOrder->group_order_id
//        ]);
        Queue::push(SendSmsJob::class, [
            'tempId' => 'ADMIN_PAY_SUCCESS_CODE',
            'id' => $groupOrder->group_order_id
        ]);

        YunxinSmsService::sendMessage('PAY_SUCCESS_CODE',$groupOrder->group_order_id);
        YunxinSmsService::sendMessage('DELIVER_NOTICE_ADMIN',$groupOrder->group_order_id);
        Queue::push(UserBrokerageLevelJob::class, ['uid' => $groupOrder->uid, 'type' => 'pay_money', 'inc' => $groupOrder->pay_price]);
        Queue::push(UserBrokerageLevelJob::class, ['uid' => $groupOrder->uid, 'type' => 'pay_num', 'inc' => 1]);
        app()->make(UserBrokerageRepository::class)->incMemberValue($groupOrder->uid, 'member_pay_num', $groupOrder->group_order_id);
    }


    public function payError(StoreGroupOrder $groupOrder, $error_msg)
    {
        $groupOrder->pay_error_msg = $error_msg;
        $groupOrder->save();
    }

    /**
     *  自动打印
     * @Author:Qinii
     * @Date: 2020/10/13
     * @param int $orderId
     * @param int $merId
     */
    public function autoPrinter(int $orderId, int $merId)
    {
        if (merchantConfig($merId, 'printing_auto_status')) {
            try {
                $this->printer($orderId, $merId);
            } catch (Exception $exception) {
                Log::info('自动打印小票报错：' . $exception);
            }
        } else {
            Log::info('自动打印小票验证：商户ID【' . $merId . '】，自动打印状态未开启');
        }
    }

    /**
     * @return string
     * @author xaboy
     * @day 2020/6/9
     */
    public function getNewOrderId($order=1)
    {
//        list($msec, $sec) = explode(' ', microtime());
//        $msectime = number_format((floatval($msec) + floatval($sec)) * 1000, 0, '', '');
//        $orderId = 'wx' . $msectime . mt_rand(10000, max(intval($msec * 10000) + 10000, 98369));
        $no = app()->make(StoreOrderNoRepository::class)->getNo($order);
        $No = str_pad($no,7,0,0);
        if($order == 2){
            $orderId = 'LE-G' . date("ymd") . $No;
        }else{
            $orderId = 'LE' . date("ymd") . $No;
        }
        return $orderId;
    }

    /**
     * @param $uid
     * @param array $takes
     * @param array $cartId
     * @param int|null $addressId
     * @param bool $confirm
     * @param null $useCoupon
     * @return array
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author xaboy
     * @day 2020/11/6
     */
    public function cartIdByOrderInfo($uid, array $takes, array $cartId, int $addressId = null, $confirm = true, $useCoupon = null)
    {
        $address = null;
        if ($addressId) {
            $addressRepository = app()->make(UserAddressRepository::class);
            $address = $addressRepository->getWhere(['uid' => $uid, 'address_id' => $addressId]);
            if (!$address['city_id'])
                throw new ValidateException('请选择正确的收货地址');
        }
        $storeCartRepository = app()->make(StoreCartRepository::class);
        $res = $storeCartRepository->checkCartList($storeCartRepository->cartIbByData($cartId, $uid, $address));
        $merchantInfo = $res['list'];
        $fail = $res['fail'];

        if (count($fail)) {
            if ($fail[0]['is_fail'])
                throw new ValidateException($fail[0]['product']['store_name'] . ' 已失效');
            if (in_array($fail[0]['product_type'], [1, 2, 3]) && !$fail[0]['userPayCount']) {
                throw new ValidateException($fail[0]['product']['store_name'] . ' 已超出购买限制');
            }
            throw new ValidateException($fail[0]['product']['store_name'] . ' 已失效');
        }

        foreach ($merchantInfo as $cart) {
            foreach ($cart['list'] as $item) {
                if ($item['product_type'] > 0 && (count($cart['list']) != 1 || count($merchantInfo) != 1)) {
                    throw new ValidateException('活动商品必须单独购买');
                }
            }
        }

        $merchantTakeRepository = app()->make(MerchantTakeRepository::class);
        $order_price = 0;
        $order_total_price = 0;
        $noDeliver = false;
        $order_type = 0;
        $presellType = 0;
        $fn = [];
        foreach ($merchantInfo as $k => $cartInfo) {
            $postageRule = [];
            $total_price = 0;
            $total_num = 0;
            $valid_total_price = 0;
            $postage_price = 0;
            $product_price = [];
            $final_price = 0;
            $down_price = 0;

            //TODO 计算邮费
            foreach ($cartInfo['list'] as $_k => $cart) {

                if ($cart['product_type'] > 0) $order_type = $cart['product_type'];

                if ($cart['product_type'] == 2) {
                    $cart->append(['productPresell', 'productPresellAttr']);
                    $final_price = bcadd($final_price, bcmul($cart['cart_num'], $cart['productPresellAttr']['final_price'], 2), 2);
                    if ($cart['productPresell']['presell_type'] == 2)
                        $down_price = bcadd($down_price, bcmul($cart['cart_num'], $cart['productPresellAttr']['down_price'], 2), 2);
                    $presellType = $cart['productPresell']['presell_type'];
                } else if ($cart['product_type'] == 3) {
                    $cart->append(['productAssistAttr']);
                } else if ($cart['product_type'] == 4) {
                    $cart->append(['activeSku']);
                }

                $price = bcmul($cart['cart_num'], $this->cartByPrice($cart), 2);
                $total_price = bcadd($total_price, $price, 2);
                $total_num += $cart['cart_num'];
                $_price = bcmul($cart['cart_num'], $this->cartByCouponPrice($cart), 2);
                if ($_price > 0) {
                    $product_price[$cart['product_id']] = bcadd($product_price[$cart['product_id']] ?? 0, $_price, 2);
                    $valid_total_price = bcadd($valid_total_price, $_price, 2);
                }
                if (!isset($product_cart[$cart['product_id']]))
                    $product_cart[$cart['product_id']] = [$cart['cart_id']];
                else
                    $product_cart[$cart['product_id']][] = $cart['cart_id'];
                if (!$address || !$cart['product']['temp']) {
                    $cartInfo['list'][$_k]['undelivered'] = true;
                    $noDeliver = true;
                    continue;
                }
                $temp1 = $cart['product']['temp'];
                $cart['undelivered'] = (!in_array($cartInfo['mer_id'], $takes)) && $temp1['undelivery'] && isset($temp1['undelives']);
                $free = $temp1['free'][0] ?? null;
                $region = $temp1['region'][0] ?? null;
                $fn[] = function () use ($cartInfo, $_k) {
                    unset($cartInfo['list'][$_k]['product']['temp']);
                };
                $cartInfo['list'][$_k] = $cart;

                if ($cart['undelivered']) {
                    $noDeliver = true;
                    continue;
                }

                if (!isset($postageRule[$cart['product']['temp_id']])) {
                    $postageRule[$cart['product']['temp_id']] = [
                        'free' => null,
                        'region' => null
                    ];
                }
                $number = $this->productByTempNumber($cart);
                $freeRule = $postageRule[$cart['product']['temp_id']]['free'];
                $regionRule = $postageRule[$cart['product']['temp_id']]['region'];
                if ($temp1['appoint'] && $free) {
                    if (!isset($freeRule)) {
                        $freeRule = $free;
                        $freeRule['cart_price'] = 0;
                        $freeRule['cart_number'] = 0;
                    }
                    $freeRule['cart_number'] = bcadd($freeRule['cart_number'], $number, 2);
                    $freeRule['cart_price'] = bcadd($freeRule['cart_price'], $price, 2);
                }

                if ($region) {
                    if (!isset($regionRule)) {
                        $regionRule = $region;
                        $regionRule['cart_price'] = 0;
                        $regionRule['cart_number'] = 0;
                    }
                    $regionRule['cart_number'] = bcadd($regionRule['cart_number'], $number, 2);
                    $regionRule['cart_price'] = bcadd($regionRule['cart_price'], $price, 2);
                }
                $postageRule[$cart['product']['temp_id']]['free'] = $freeRule;
                $postageRule[$cart['product']['temp_id']]['region'] = $regionRule;
            }

            foreach ($postageRule as $item) {
                $freeRule = $item['free'];
                if ($freeRule && $freeRule['cart_number'] >= $freeRule['number'] && $freeRule['cart_price'] >= $freeRule['price'])
                    continue;
                if (!$item['region']) continue;
                $regionRule = $item['region'];
                $postage = $regionRule['first_price'];
                if ($regionRule['first'] > 0 && $regionRule['cart_number'] > $regionRule['first']) {
                    $num = ceil(bcdiv(bcsub($regionRule['cart_number'], $regionRule['first'], 2), $regionRule['continue'], 2));
                    $postage = bcadd($postage, bcmul($num, $regionRule['continue_price'], 2), 2);
                }
                $postage_price = bcadd($postage_price, $postage, 2);
            }
            $coupon_price = 0;
            $use_coupon_product = [];
            $use_store_coupon = 0;
            foreach ($cartInfo['coupon'] as $__k => $coupon) {
                if (!$coupon['coupon']['type']) continue;
                if (!is_null($useCoupon)) {
                    if (isset($useCoupon[$cartInfo['mer_id']])) {
                        $productCoupon = $useCoupon[$cartInfo['mer_id']]['product'] ?? [];
                        if (!count($productCoupon) || !in_array($coupon['coupon_user_id'], $productCoupon))
                            continue;
                    } else {
                        continue;
                    }
                }
                //商品券
                if (count(array_intersect(array_column($coupon['product'], 'product_id'), array_keys($product_price))) == 0) {
                    unset($cartInfo['coupon'][$__k]);
                    continue;
                }
                $flag = false;
                foreach ($coupon['product'] as $_product) {
                    if (isset($product_price[$_product['product_id']]) && $product_price[$_product['product_id']] >= $coupon['use_min_price']) {
                        $flag = true;
                        if ($confirm && !isset($use_coupon_product[$_product['product_id']])) {
                            $coupon_price = bcadd($coupon_price, $coupon['coupon_price'], 2);
                            $use_coupon_product[$_product['product_id']] = $coupon['coupon_user_id'];
                            $cartInfo['coupon'][$__k]['checked'] = true;
                        }
                        break;
                    }
                }
                if (!isset($cartInfo['coupon'][$__k]['checked']))
                    $cartInfo['coupon'][$__k]['checked'] = false;
                if (!$flag) unset($cartInfo['coupon'][$__k]);
            }
            $pay_price = max(bcsub($valid_total_price, $coupon_price, 2), 0);
            $_pay_price = $pay_price;
            foreach ($cartInfo['coupon'] as $__k => $coupon) {
                if ($coupon['coupon']['type']) continue;
                if (!is_null($useCoupon)) {
                    if (isset($useCoupon[$cartInfo['mer_id']])) {
                        $store = $useCoupon[$cartInfo['mer_id']]['store'] ?? '';
                        if (!$store || $coupon['coupon_user_id'] != $store)
                            continue;
                    } else {
                        continue;
                    }
                }

                //店铺券
                if ($valid_total_price >= $coupon['use_min_price']) {
                    if (!$confirm || $pay_price <= 0 || $use_store_coupon) {
                        $cartInfo['coupon'][$__k]['checked'] = false;
                        continue;
                    }
                    $use_store_coupon = $coupon['coupon_user_id'];
                    $coupon_price = bcadd($coupon_price, $coupon['coupon_price'], 2);
                    $_pay_price = bcsub($_pay_price, $coupon['coupon_price'], 2);
                    $cartInfo['coupon'][$__k]['checked'] = true;
                } else {
                    unset($cartInfo['coupon'][$__k]);
                }
            }
            $take = $merchantTakeRepository->get($cartInfo['mer_id']);
            $org_price = bcadd(bcsub($total_price, $valid_total_price, 2), max($_pay_price, 0), 2);
            if ($presellType == 2)
                $org_price = max(bcsub($org_price, $final_price, 2), $down_price);
            $coupon_price = min($coupon_price, bcsub($total_price, $down_price, 2));
            if ($order_type != 2 || $presellType != 2) {
                $pay_price = bcadd($postage_price, $org_price, 2);
            } else {
                $pay_price = $org_price;
            }

            foreach ($fn as $callback) {
                $callback();
            }

            $cartInfo['take'] = $take['mer_take_status'] == '1' ? $take : ['mer_take_status' => 0];
            $cartInfo['coupon'] = array_values($cartInfo['coupon']);
            $postage_price = round($postage_price,2);
            $cartInfo['order'] = compact('order_type', 'final_price', 'down_price', 'valid_total_price', 'product_cart', 'product_price', 'postage_price', 'org_price', 'total_price', 'total_num', 'pay_price', 'coupon_price', 'use_coupon_product', 'use_store_coupon');
            $merchantInfo[$k] = $cartInfo;
            $order_price = bcadd($order_price, $merchantInfo[$k]['order']['pay_price'], 2);
            $order_total_price = bcadd($order_total_price, $total_price, 2);
        }
        return ['order_type' => $order_type, 'order_price' => $order_price, 'total_price' => $order_total_price, 'address' => $address, 'order' => $merchantInfo, 'status' => $address ? ($noDeliver ? 'noDeliver' : 'finish') : 'noAddress'];
    }

    public function v2CartIdByOrderInfo($user, array $cartId, array $takes = null, array $useCoupon = null, bool $useIntegral = false, int $addressId = null, $createOrder = false, $expressId = null, string $refCode = '')
    {
        $uid = $user->uid;
        $userIntegral = $user->integral;
        $refCode = trim($refCode);
        $influencerInfo = null;
        $influencerDiscounts = [];
        if ($refCode !== '') {
            $influencerInfo = Db::name('influencer')
                ->where('ref_code', $refCode)
                ->where('status', 1)
                ->field('influencer_id,ref_code,commission_rate,discount')
                ->find();
        }
        $address = null;
        //验证地址
        if ($addressId) {
            $addressRepository = app()->make(UserAddressRepository::class);
            $address = $addressRepository->getWhere(['uid' => $uid, 'address_id' => $addressId]);
        }
        $storeCartRepository = app()->make(StoreCartRepository::class);
        $res = $storeCartRepository->checkCartList($storeCartRepository->cartIbByData($cartId, $uid, $address));
        $merchantInfo = $res['list'];
        if ($influencerInfo) {
            $productIds = [];
            foreach ($merchantInfo as $cartInfo) {
                foreach ($cartInfo['list'] as $cart) {
                    $productIds[] = (int)$cart['product_id'];
                }
            }
            $productIds = array_values(array_unique(array_filter($productIds)));
            if ($productIds) {
                $influencerDiscounts = Db::name('influencer_product')
                    ->where('influencer_id', $influencerInfo['influencer_id'])
                    ->whereIn('product_id', $productIds)
                    ->column('commission_rate', 'product_id');
            }
        }
        $fail = $res['fail'];
        $lang = get_multi_lang();

        //检查购物车失效数据
        if (count($fail)) {
            if ($fail[0]['is_fail'])
                throw new ValidateException($fail[0]['product']['store_name'] . ' 已失效');
            if (in_array($fail[0]['product_type'], [1, 2, 3]) && !$fail[0]['userPayCount']) {
                throw new ValidateException($fail[0]['product']['store_name'] . ' 已超出购买限制');
            }
            throw new ValidateException($fail[0]['product']['store_name'] . ' 已失效');
        }

        //检查商品类型, 活动商品只能单独购买
        foreach ($merchantInfo as $cart) {
            foreach ($cart['list'] as $item) {
                if ($item['product_type'] > 0 && (count($cart['list']) != 1 || count($merchantInfo) != 1)) {
                    throw new ValidateException('活动商品必须单独购买');
                }
            }
        }

        $merchantTakeRepository = app()->make(MerchantTakeRepository::class);
        $order_price = 0;
        $order_total_price = 0;
        $order_total_integral = 0;
        $order_total_integral_price = 0;
        $order_total_give_integral = 0;
        $order_coupon_price = 0;
        $noDeliver = false;
        $order_type = 0;
        $presellType = 0;
        $order_class = 1;
        $postage_price = 0;
        $all_total_postage = 0;
        $fn = [];
        $i_postage = 0;
        $i_clearance = 0;
        //积分配置
        $sysIntegralConfig = systemConfig(['integral_money', 'integral_status', 'integral_order_rate']);
        $merIntegralFlag = false;
        // 循环计算每个店铺的订单数据
        $recommend_id = 0;
        $ot_total_price = 0;
        foreach ($merchantInfo as $k => $cartInfo) {
            $postageRule = [];
            $total_price = 0;
            $total_num = 0;
            $valid_total_price = 0;
            $influencer_discount_price = 0;
            $influencer_discount_base = 0;
            $total_postage = 0;
            $product_price = [];
            $final_price = 0;
            $down_price = 0;
            $weight = 0;
            $allWeight = 0;

            //是否自提
            $isTake = in_array($cartInfo['mer_id'], $takes ?? []);

            if (!$createOrder && !$isTake) {
                $isTake = count($cartInfo['delivery_way']) == 1 && $cartInfo['delivery_way'][0] == '1';
            }

            //自提信息
            $take = $merchantTakeRepository->get($cartInfo['mer_id']);
            $cartInfo['take'] = $take;

            if ($createOrder) {
                if ($isTake && !in_array('1', $cartInfo['delivery_way'], true))
                    throw new ValidateException($cartInfo['mer_name'] . lang('Pick_up_is_not_supported'));
                if (!$isTake && (count($cartInfo['delivery_way']) && !in_array('2', $cartInfo['delivery_way'], true)))
                    throw new ValidateException($cartInfo['mer_name'] . lang('Express_delivery_is_not_supported'));
            }

            //加载商品数据
            foreach ($cartInfo['list'] as $_k => $cart) {
                if($k == 0 && $_k == 0) $order_class = $cart['order_class'];
                if($order_class != $cart['order_class'])
                    throw new ValidateException(lang('cannot_be_paid_for_at_the_same_time'));
                //获取订单类型, 活动商品单次只能购买一个
                if ($cart['product_type'] > 0) $order_type = $cart['product_type'];
                $delivery_way = $cart['product']['delivery_way'] ? explode(',', $cart['product']['delivery_way']) : [];
                if ($createOrder) {
                    if ($isTake && !in_array('1', $delivery_way, true))
                        throw new ValidateException($cart['product']['store_name'] . lang('Pick_up_is_not_supported'));
                    if (!$isTake && (count($delivery_way) && !in_array('2', $delivery_way, true)))
                        throw new ValidateException($cart['product']['store_name'] . lang('Express_delivery_is_not_supported'));
                }
                //预售订单
                if ($cart['product_type'] == 2) {
                    $cart->append(['productPresell', 'productPresellAttr']);
                    //助力订单
                } else if ($cart['product_type'] == 3) {
                    $cart->append(['productAssistAttr']);
                    //拼团订单
                } else if ($cart['product_type'] == 4) {
                    $cart->append(['activeSku']);
                }
            }

            //如果是预售订单 获取预售的订单的首款,尾款预售类型
            if ($order_type == 2) {
                $final_price = bcadd($final_price, bcmul($cart['cart_num'], $cart['productPresellAttr']['final_price'], 2), 2);
                if ($cart['productPresell']['presell_type'] == 2)
                    $down_price = bcadd($down_price, bcmul($cart['cart_num'], $cart['productPresellAttr']['down_price'], 2), 2);
                $presellType = $cart['productPresell']['presell_type'];
            }

            //获取运费规则和统计商品数据
            foreach ($cartInfo['list'] as $_k => $cart) {
                $price = bcmul($cart['cart_num'], $this->cartByPrice($cart), 2);
                $cartInfo['list'][$_k]['total_price'] = $price;
                $total_price = bcadd($total_price, $price, 2);
                $total_num += $cart['cart_num'];
                $_price = bcmul($cart['cart_num'], $this->cartByCouponPrice($cart), 2);
                if ($_price > 0) {
                    $product_price[$cart['product_id']] = bcadd($product_price[$cart['product_id']] ?? 0, $_price, 2);
                    $valid_total_price = bcadd($valid_total_price, $_price, 2);
                }
                if (!isset($product_cart[$cart['product_id']]))
                    $product_cart[$cart['product_id']] = [$cart['cart_id']];
                else
                    $product_cart[$cart['product_id']][] = $cart['cart_id'];

                $temp1 = $cart['product']['temp'];
                $free = $temp1['free'][0] ?? null;
                $region = $temp1['region'][0] ?? null;

                if (!$cart['product']['delivery_free'] && !$isTake && (!$address || !$cart['product']['temp'] || ($temp1['undelivery'] == 2 && !$free && (!$region || !$region['city_id'])))) {
                    $cartInfo['list'][$_k]['undelivered'] = true;
                    $noDeliver = true;
                    continue;
                }
                $cart['undelivered'] = (!$isTake) && $temp1['undelivery'] == 1 && isset($temp1['undelives']);
                $fn[] = function () use ($cartInfo, $_k) {
                    unset($cartInfo['list'][$_k]['product']['temp']);
                };
                $cartInfo['list'][$_k] = $cart;

                if ($cart['undelivered']) {
                    $noDeliver = true;
                    continue;
                }
                if ($cart['product']['delivery_free']) {
                    continue;
                }
                if (!isset($postageRule[$cart['product']['temp_id']])) {
                    $postageRule[$cart['product']['temp_id']] = [
                        'free' => null,
                        'region' => null
                    ];
                }
                $number = $this->productByTempNumber($cart);
                $freeRule = $postageRule[$cart['product']['temp_id']]['free'];
                $regionRule = $postageRule[$cart['product']['temp_id']]['region'];
                if ($temp1['appoint'] && $free) {
                    if (!isset($freeRule)) {
                        $freeRule = $free;
                        $freeRule['cart_price'] = 0;
                        $freeRule['cart_number'] = 0;
                    }
                    $freeRule['cart_number'] = bcadd($freeRule['cart_number'], $number, 2);
                    $freeRule['cart_price'] = bcadd($freeRule['cart_price'], $price, 2);
                }

                if ($region) {
                    if (!isset($regionRule)) {
                        $regionRule = $region;
                        $regionRule['cart_price'] = 0;
                        $regionRule['cart_number'] = 0;
                    }
                    $regionRule['cart_number'] = bcadd($regionRule['cart_number'], $number, 2);
                    $regionRule['cart_price'] = bcadd($regionRule['cart_price'], $price, 2);
                }
                $postageRule[$cart['product']['temp_id']]['free'] = $freeRule;
                $postageRule[$cart['product']['temp_id']]['region'] = $regionRule;
            }

            if (!$isTake) {
                //计算运费 (不需要计算邮费 改2022/4/27)
//                foreach ($postageRule as $item) {
//                    $freeRule = $item['free'];
//                    if ($freeRule && $freeRule['cart_number'] >= $freeRule['number'] && $freeRule['cart_price'] >= $freeRule['price'])
//                        continue;
//                    if (!$item['region']) continue;
//                    $regionRule = $item['region'];
//                    $postage = $regionRule['first_price'];
//                    if ($regionRule['first'] > 0 && $regionRule['cart_number'] > $regionRule['first']) {
//                        $num = ceil(bcdiv(bcsub($regionRule['cart_number'], $regionRule['first'], 2), $regionRule['continue'], 2));
//                        $postage = bcadd($postage, bcmul($num, $regionRule['continue_price'], 2), 2);
//                    }
//                    $postage_price = bcadd($postage_price, $postage, 2);
//                }
            }
            $allMonty = 0;

            if($address){
                $expressMoney = app()->make(ExpressMoney::class);
                $mexico_id = $address['city_id'];
                if($allWeight == 0) $allWeight = 1;
                $cheap = $expressMoney->getExpressMoneyList($mexico_id,$allWeight);
                if($cheap){
                    $allMonty = (float)$cheap['money'];
                    $recommend_id = $cheap['express_id'];
                }else{
                    $allMonty = 0;
                }
                $recommend_id = 578;
                $expressId = 578;
                if($expressId){
                    $total_postage = $expressMoney->getExpressMoney($expressId,$mexico_id,$allWeight);
                }else{
                    $total_postage = $allMonty;
                }
            }else{
                $total_postage = $allMonty;
            }
            $postage_price = $total_postage;
            $coupon_price = 0;
            $use_coupon_product = [];
            $use_store_coupon = 0;

            $useCouponFlag = isset($useCoupon[$cartInfo['mer_id']]);
            $merCouponIds = (array)($useCoupon[$cartInfo['mer_id']] ?? []);
            $sortIds = $merCouponIds;
            $all_coupon_product = [];
            $defaultSort = [];
            if (count($merCouponIds)) {
                foreach ($cartInfo['coupon'] as &$item) {
                    $defaultSort[] = &$item;
                    if (!in_array($item['coupon_user_id'], $sortIds, true)) {
                        $sortIds[] = $item['coupon_user_id'];
                    }
                }
                array_multisort($sortIds, SORT_ASC, SORT_NUMERIC, $cartInfo['coupon']);
            }
            //过滤不可用店铺优惠券
            foreach ($cartInfo['coupon'] as $__k => $coupon) {
                if (!$coupon['coupon']['type']) continue;

                $cartInfo['coupon'][$__k]['disabled'] = false;
                $cartInfo['coupon'][$__k]['checked'] = false;

                if (count(array_intersect(array_column($coupon['product'], 'product_id'), array_keys($product_price))) == 0) {
                    $cartInfo['coupon'][$__k]['disabled'] = true;
                    continue;
                }
                $flag = false;
                foreach ($coupon['product'] as $_product) {
                    if(isset($product_price[$_product['product_id']])){
                        $product_price[$_product['product_id']] = get_exchange($product_price[$_product['product_id']]);
                        $cartInfo['coupon'][$__k]['product_ids'][] = $product_price[$_product['product_id']];
                    }

                    if (isset($product_price[$_product['product_id']]) && $product_price[$_product['product_id']] >= $coupon['use_min_price']) {
                        $flag = true;
                        break;
                    }
                }
                if (!$flag) {
                    $cartInfo['coupon'][$__k]['disabled'] = true;
                }
                if (!$cartInfo['coupon'][$__k]['disabled']) {
                    $all_coupon_product[] = $coupon['coupon_user_id'];
                }
            }

//            if ($useCouponFlag && count(array_diff($all_coupon_product, $use_coupon_product))) {
//                throw new ValidateException('请选择有效的商品券');
//            }
            //计算商品券金额
            foreach ($cartInfo['coupon'] as $__k => $coupon) {
                if (!$coupon['coupon']['type']) continue;
                if ($coupon['disabled']) continue;

                foreach ($coupon['product'] as $_product) {
                    if(isset($product_price[$_product['product_id']])){
                        $pricecoupon = get_exchange($product_price[$_product['product_id']]);
                    }
                    if (isset($product_price[$_product['product_id']]) && $pricecoupon >= $coupon['use_min_price']) {
                        if ($useCouponFlag) {
                            if (!in_array($coupon['coupon_user_id'], $merCouponIds) || isset($use_coupon_product[$_product['product_id']])) {
                                continue;
                            }
                        } else if (isset($use_coupon_product[$_product['product_id']])) {
                            continue;
                        }
                        $coupon_price = bcadd($coupon_price, $coupon['coupon_price'], 2);
                        $use_coupon_product[$_product['product_id']] = $coupon;
                        $cartInfo['coupon'][$__k]['checked'] = true;
                        break;
                    }
                }
            }
            $pay_price = max(bcsub($valid_total_price, $coupon_price, 2), 0);
            $pay_price = get_exchange($pay_price);

            $_pay_price = $pay_price;

            //计算店铺券
            foreach ($cartInfo['coupon'] as $__k => $coupon) {
                if ($coupon['coupon']['type']) continue;
                $cartInfo['coupon'][$__k]['checked'] = false;
                $cartInfo['coupon'][$__k]['disabled'] = $pay_price <= 0 || !!$use_store_coupon;
                if ($use_store_coupon || $pay_price <= 0) continue;

                //店铺券

                $valid_total_price22 = $valid_total_price;
                if ($valid_total_price22 >= $coupon['use_min_price']) {
                    if ($useCouponFlag) {
                        if (!in_array($coupon['coupon_user_id'], $merCouponIds)) {
                            continue;
                        }
                    }
                    $use_store_coupon = $coupon;
                    $coupon_price = bcadd($coupon_price, $coupon['coupon_price'], 2);
                    $_pay_price = bcsub($_pay_price, $coupon['coupon_price'], 2);
                    $cartInfo['coupon'][$__k]['checked'] = true;
                } else {
                    $cartInfo['coupon'][$__k]['disabled'] = true;
                }
            }

            $productCouponRate = [];
            $storeCouponRate = null;
            $useCouponIds = [];
            //计算优惠占比
            foreach ($use_coupon_product as $productId => $coupon) {
                $productCouponRate[$productId] = [
                    'rate' => $product_price[$productId] > 0 ? bcdiv($coupon['coupon_price'], $product_price[$productId], 4) : 1,
                    'coupon_price' => $coupon['coupon_price'],
                    'price' => $product_price[$productId]
                ];
                $useCouponIds[] = $coupon['coupon_user_id'];
            }

            if ($use_store_coupon) {
                $storeCouponRate = [
                    'rate' => $pay_price > 0 ? bcdiv($use_store_coupon['coupon_price'], $pay_price, 4) : 1,
                    'coupon_price' => $use_store_coupon['coupon_price'],
                    'price' => $coupon_price
                ];
                $useCouponIds[] = $use_store_coupon['coupon_user_id'];
            }

            //计算单个商品实际支付金额
            foreach ($cartInfo['list'] as $_k => $cart) {
                $cartTotalPrice = bcmul($this->cartByPrice($cart), $cart['cart_num'], 2);
                if (!$cart['product_type'] && $cartTotalPrice > 0) {
                    if (isset($productCouponRate[$cart['product_id']])) {
                        //计算每个商品优惠金额(商品券)
                        if ($productCouponRate[$cart['product_id']]['rate'] >= 1) {
                            $cartTotalPrice = 0;
                        } else {
                            array_pop($product_cart);
                            if (!count($product_cart)) {
                                $cartTotalPrice = bcsub($cartTotalPrice, $productCouponRate[$cart['product_id']]['coupon_price'], 2);
                            } else {
                                $couponPrice = bcmul($cartTotalPrice, $productCouponRate[$cart['product_id']]['rate'], 2);
                                $cartTotalPrice = bcsub($cartTotalPrice, $couponPrice, 2);
                                $productCouponRate[$cart['product_id']]['coupon_price'] = bcsub($productCouponRate[$cart['product_id']]['coupon_price'], $couponPrice, 2);
                            }
                        }
                    }

                    //(店铺券)
                    if ($storeCouponRate && $cartTotalPrice > 0) {
                        if ($storeCouponRate['rate'] >= 1) {
                            $cartTotalPrice = 0;
                        } else {
                            if (count($cartInfo['list']) == $_k + 1) {
                                $cartTotalPrice = bcsub($cartTotalPrice, $storeCouponRate['coupon_price'], 2);
                            } else {
                                $couponPrice = bcmul($cartTotalPrice, $storeCouponRate['rate'], 2);
                                $cartTotalPrice = bcsub($cartTotalPrice, $couponPrice, 2);
                                $storeCouponRate['coupon_price'] = bcsub($storeCouponRate['coupon_price'], $couponPrice, 2);
                            }
                        }
                    }

                    if ($influencerInfo) {
                        $productDiscount = $influencerDiscounts[$cart['product_id']] ?? null;
                        $discount = is_numeric($productDiscount) && (float)$productDiscount > 0
                            ? $productDiscount
                            : $influencerInfo['discount'];
                        if (!is_numeric($discount) || !is_finite((float)$discount) || (float)$discount < 0 || (float)$discount > 100) {
                            throw new ValidateException('达人商品折扣须为0到100之间的数字');
                        }
                        if ($cartTotalPrice > 0) {
                            $influencer_discount_base = bcadd($influencer_discount_base, $cartTotalPrice, 2);
                        }
                        if ((float)$discount > 0) {
                            $discountedPrice = bcmul($cartTotalPrice, bcdiv((string)$discount, '100', 4), 2);
                            $influencer_discount_price = bcadd(
                                $influencer_discount_price,
                                bcsub($cartTotalPrice, $discountedPrice, 2),
                                2
                            );
                            $cartTotalPrice = $discountedPrice;
                            $cartInfo['list'][$_k]['influencer_discount_rate'] = (float)$discount;
                        }
                    }
                }

                //单个商品实际支付金额
                $cartInfo['list'][$_k]['true_price'] = $cartTotalPrice;

            }
            if ($influencer_discount_price > 0) {
                $coupon_price = bcadd($coupon_price, $influencer_discount_price, 2);
                $_pay_price = max(bcsub($_pay_price, $influencer_discount_price, 2), 0);
            }

            $merIntegralConfig = merchantConfig($cartInfo['mer_id'], ['mer_integral_status', 'mer_integral_rate']);
            $merIntegralConfig['mer_integral_rate'] = min(1, $merIntegralConfig['mer_integral_rate'] > 0 ? bcdiv($merIntegralConfig['mer_integral_rate'], 100, 4) : $merIntegralConfig['mer_integral_rate']);

            $total_integral = 0;
            $total_integral_price = 0;

            $merIntegralFlag = $merIntegralFlag || ((bool)$merIntegralConfig['mer_integral_status']);

            $integralFlag = $useIntegral && $sysIntegralConfig['integral_status'] && $sysIntegralConfig['integral_money'] > 0 && $merIntegralConfig['mer_integral_status'];
            //计算积分抵扣
            foreach ($cartInfo['list'] as $_k => $cart) {
                //只有普通商品可以抵扣
                if ($cart['product_type'] == 0 && $integralFlag && $userIntegral > 0 && $_pay_price > 0) {
                    $integralRate = $cart['product']['integral_rate'];
                    if ($integralRate < 0) {
                        $integralRate = $merIntegralConfig['mer_integral_rate'];
                    } else {
                        $integralRate = min(bcdiv($integralRate, 100, 4), 1);
                    }
                    if ($integralRate > 0) {
                        $productIntegralPrice = min(bcmul(bcmul($this->cartByPrice($cart), $cart['cart_num'], 2), $integralRate, 2), $cart['true_price']);
                        if ($productIntegralPrice > 0) {
                            $productIntegral = ceil(bcdiv($productIntegralPrice, $sysIntegralConfig['integral_money'], 3));
                            if ($productIntegral <= $userIntegral) {
                                $userIntegral = bcsub($userIntegral, $productIntegral, 0);
                                //使用多少积分抵扣了多少金额
                                $cartInfo['list'][$_k]['integral'] = [
                                    'use' => $productIntegral,
                                    'price' => $productIntegralPrice
                                ];
                            } else {
                                $productIntegralPrice = bcmul($userIntegral, $sysIntegralConfig['integral_money'], 2);
                                //使用多少积分抵扣了多少金额
                                $cartInfo['list'][$_k]['integral'] = [
                                    'use' => $userIntegral,
                                    'price' => $productIntegralPrice
                                ];
                                $userIntegral = 0;
                            }

                            $cartInfo['list'][$_k]['true_price'] = bcsub($cart['true_price'], $cartInfo['list'][$_k]['integral']['price'], 2);
                            $_pay_price = bcsub($_pay_price, $cartInfo['list'][$_k]['integral']['price'], 2);

                            $total_integral_price = bcadd($total_integral_price, $cartInfo['list'][$_k]['integral']['price'], 2);
                            $total_integral = bcadd($total_integral, $cartInfo['list'][$_k]['integral']['use'], 0);
                            continue;
                        }
                    }
                }
                $cartInfo['list'][$_k]['integral'] = null;
            }

            $order_total_integral = bcadd($order_total_integral, $total_integral, 0);
            $order_total_integral_price = bcadd($order_total_integral_price, $total_integral_price, 2);


//            //计算赠送积分
//            foreach ($cartInfo['list'] as $_k => $cart) {
//                $give_integral = 0;
//                //计算赠送积分, 只有普通商品赠送积分
//                if ($giveIntegralFlag && $cart['product_type'] == 0 && $cart['true_price'] > 0) {
//                    $give_integral = floor(bcmul($cart['true_price'], $sysIntegralConfig['integral_order_rate'], 1));
//                }
//                if ($give_integral > 0) {
//                    $cartInfo['list'][$_k]['give_integral'] = $give_integral;
//                    $cartInfo['list'][$_k]['product_give_integral'] = bcmul($give_integral, $cart['cart_num'], 0);
//                    $total_give_integral = bcadd($total_give_integral, $cartInfo['list'][$_k]['product_give_integral'], 0);
//                } else {
//                    $cartInfo['list'][$_k]['give_integral'] = 0;
//                    $cartInfo['list'][$_k]['product_give_integral'] = 0;
//                }
//            }

            //计算订单商品金额
            $org_price = bcadd(bcsub($total_price, $valid_total_price, 2), max($_pay_price, 0), 2);
            if ($presellType == 2) {
                $org_price = max(bcsub($org_price, $final_price, 2), $down_price);
            }

            //获取可优惠金额
            $coupon_price = min($coupon_price, bcsub($total_price, $down_price, 2));
            $order_coupon_price = bcadd($coupon_price, $order_coupon_price, 2);

            //计算订单金额
            if ($order_type != 2 || $presellType != 2) {
                $pay_price = bcadd($postage_price, $org_price, 2);
            } else {
                $pay_price = $org_price;
            }
            $giveIntegralFlag = $sysIntegralConfig['integral_status'] && $sysIntegralConfig['integral_order_rate'] > 0;
            $total_give_integral = 0;
            //计算赠送积分, 只有普通商品赠送积分
            if ($giveIntegralFlag && !$order_type && $pay_price > 0) {
                $total_give_integral = floor(bcmul($pay_price, $sysIntegralConfig['integral_order_rate'], 0));
            }
            $order_total_give_integral = bcadd($total_give_integral, $order_total_give_integral, 0);

            foreach ($fn as $callback) {
                $callback();
            }

            $org_price = get_exchange($org_price);
            $pay_price = $total_price;
            $valid_total_price = get_exchange($valid_total_price);
            $cartInfo['order'] = compact(
                'total_give_integral',
                'total_integral_price',
                'total_integral',
                'useCouponIds',
                'order_type',
                'final_price',
                'down_price',
                'valid_total_price',
                'postage_price',
                'total_postage',
                'org_price',
                'total_price',
                'total_num',
                'pay_price',
                'coupon_price',
                'influencer_discount_price',
                'isTake'
            );
            $cartInfo['order']['influencer_discount_price'] = $influencer_discount_price;
            $cartInfo['order']['influencer_discount_ratio'] = $influencer_discount_base > 0
                ? (float)bcmul(
                    bcdiv(
                        bcsub($influencer_discount_base, $influencer_discount_price, 4),
                        $influencer_discount_base,
                        4
                    ),
                    '100',
                    2
                )
                : 0;
            if (count($defaultSort)) {
                $cartInfo['coupon'] = $defaultSort;
            }
            if (strcmp($lang, 'chinese') != 0) {
                $cartInfo['mer_name'] = $cartInfo["mer_name_$lang"];
                foreach ($cartInfo['list'] as $key => $val) {
                    $cartInfo['list'][$key]['product']['store_name'] = $val['product']["store_name_$lang"];
                }
            }
            $is_postage = 0;
            $is_clearance = 0;
            $volume = 0;
            foreach ($cartInfo['list'] as $key => $val) {
                if($val['order_class'] == 1){
                    $weight = (float)$weight + ((float)$val['productAttr']['weight'] * $val['cart_num']);
                }
                $is_postage = $is_postage + get_exchange($val['productAttr']['freight']) * $val['cart_num'];
                $is_clearance = $is_clearance + get_exchange($val['productAttr']['clearance']) * $val['cart_num'];
                if($val['productAttr']['box_long'] > 0){
                    $volume += ((float)$val['productAttr']['box_long'] * (float)$val['productAttr']['box_wide'] * (float)$val['productAttr']['box_high']) / 5000;
                }
                if($val['productAttr']['ot_price'] > $val['productAttr']['price']){
                    $cartInfo['list'][$key]['productAttr']['discount'] = round((((float)$val['productAttr']['ot_price'] - (float)$val['productAttr']['price']) / (float)$val['productAttr']['ot_price']) * 100 , 0);
                }else{
                    $cartInfo['list'][$key]['productAttr']['discount'] = 0;
                }
                $ot_total_price += $val['productAttr']['ot_price'] * $val['cart_num'];
            }
            $allWeight = $allWeight + $weight;
            $i_postage = $i_postage + $is_postage;
            $i_clearance = $i_clearance + $is_clearance;
            //本地直购计算运费
            if($order_class == 1){
                //$postage = 50;
                $postage = 0;
                $weight = ceil($weight);
                $volume = ceil($volume);
                $weight = $weight > $volume ? $weight : $volume;
                $weight = $weight == 0 ? 1 : $weight;
                if($weight > 30){
                    $weight = 30;
                }
                $expressMoney = app()->make(ExpressMoney::class);
                $money = 0;
                if($addressId){
                    $mexico_id = $address['city_id'];
                    $money = $expressMoney->getExpressMoney($expressId,$mexico_id,$weight);
                }else{
                    $money = 42;
                }
//                if($weight > 10){
//                    $postage = $postage + (ceil($weight - 10) * 12.5);
//                }

                if($money){
                    $postage_price = $money;
                }else{
                    $postage_price = bcadd($postage_price, $postage, 2);
                }
                if($order_price >= 199){
                    $postage_price = 0;
                }
                $cartInfo['order']['postage_price'] = $postage_price;
                $cartInfo['order']['total_postage'] = $postage_price;
                $cartInfo['order']['clearance_price'] = 0;
            }else{
                $cartInfo['order']['postage_price'] = $is_postage;
                $cartInfo['order']['clearance_price'] = $is_clearance;
            }
            $merchantInfo[$k] = $cartInfo;
            $all_total_postage += $postage_price;
            //$total_postage = bcadd($total_postage, $postage_price, 2);
            $order_price = bcadd($order_price, $pay_price, 2);
            $total_price = bcadd($total_price, $total_postage, 2);
            //$total_price = bcadd($order_total_price, $total_price, 2);
        }



        //兼容v1
        $total_postage = $all_total_postage;
        $status = $address ? ($noDeliver ? 'noDeliver' : 'finish') : 'noAddress';
        $order = $merchantInfo;
        $openIntegral = $merIntegralFlag && !$order_type && $sysIntegralConfig['integral_status'] && $sysIntegralConfig['integral_money'] > 0;
        $order_price = $order_price - (float)$order_coupon_price;
        if($order_class == 1){
            $postage_price = round($total_postage,2);
            $product = $order[0]['list'];
            if(count($product) == 1 && $product[0]['product']['product_id'] == 886){
                $postage_price = 0;
            }
            if($order_price >= 199){
                $total_postage = 0;
                $postage_price = 0;
            }
        }else{
            $postage_price = round($i_postage,2);
        }
        $total_price = round($order_price + $postage_price, 2);
        $order_total_give_integral = get_exchange($order_total_give_integral);
        $order_total_integral = get_exchange($order_total_integral);
        $order_total_integral_price = get_exchange($order_total_integral_price);
        $ot_total_price = round($ot_total_price,2);
        $total_price = round($total_price,2);
        $order_price = round($order_price,2);
        $influencer = $influencerInfo;
        return compact(
            'order_type',
            'order_price',
            'total_price',
            'total_postage',
            'order_total_integral',
            'order_total_integral_price',
            'order_total_give_integral',
            'order_coupon_price',
            'order',
            'influencer',
            'status',
            'address',
            'openIntegral',
            'useIntegral',
            'order_class',
            'postage_price',
            'expressId',
            'allMonty',
            'recommend_id',
            'ot_total_price'
        );
    }

    public function v2CreateOrder(int $pay_type, $user, array $cartId, array $mark, array $receipt_data, array $takes = null, array $useCoupon = null, bool $useIntegral = false, int $addressId = null, $deposit_point,$expressId = null,$influencer, string $refCode = '')
    {
        //$pay_type = 2;
        $uid = $user->uid;
        $orderInfo = $this->v2CartIdByOrderInfo($user, $cartId, $takes, $useCoupon, $useIntegral, $addressId, true,$expressId,$refCode);

        if ($orderInfo['status'] == 'noDeliver') throw new ValidateException('部分商品不支持该区域');
        if (!$orderInfo['address']) throw new ValidateException(lang('Please_select_the_correct_shipping_address'));
        if (!$orderInfo['address']['city_id']) throw new ValidateException(lang('Please_improve_your_area'));

        $orderType = $orderInfo['order_type'];
        if ($orderType && (count($orderInfo['order']) > 1 || count($orderInfo['order'][0]['list']) > 1)) {
            throw new ValidateException('活动商品请单独购买');
        }

        $cartList = $orderInfo['order'];

        $cartSpread = 0;

        foreach ($cartList as $cartInfo) {
            //检查发票状态
            if (isset($receipt_data[$cartInfo['mer_id']]) && !$cartInfo['openReceipt'])
                throw new ValidateException('该店铺不支持开发票');

            foreach ($cartInfo['list'] as $cart) {
                if (!$cartSpread && $cart['spread_id']) {
                    $cartSpread = $cart['spread_id'];
                }
            }
        }

        if ($cartSpread) {
            app()->make(UserRepository::class)->bindSpread($user, $cartSpread);
        }

        $isSelfBuy = $user->is_promoter && systemConfig('extension_self') ? 1 : 0;
        if ($isSelfBuy) {
            $spreadUser = $user;
            $topUser = $user->valid_spread;
        } else {
            $spreadUser = $user->valid_spread;
            $topUser = $user->valid_top;
        }
        $spreadUid = $spreadUser->uid ?? 0;
        $topUid = $topUser->uid ?? 0;

        $merchantRepository = app()->make(MerchantRepository::class);
        $giveCouponIds = [];
        $ex = systemConfig('extension_status');
        $address = $orderInfo['address'];
        $user_address = $address['street'] . '--' . $address['external_number'] . '--' . $address['detail'] . '--' . $address['district'] . '--' . $address['post_code'] . '--' . $address['state'] . '--'  . $address['city'];
        $user_address = implode('--', array_map(function($val) {
            return $val ?? ''; // 处理null值
        }, [
            $address['street'],
            $address['external_number'],
            $address['detail'],
            $address['district'],
            $address['post_code'],
            $address['state'],
            $address['city']
        ]));
        $allUseCoupon = [];
        $totalNum = 0;
        $totalPostage = 0;
        $totalClearance = 0;
        $totalCost = 0;
        $cartIds = [];
        $total_length = 0;
        $total_width = 0;
        $total_height = 0;
        $total_weight = 0;
        $total_price = 0;
        foreach ($cartList as $k => $cartInfo) {

            //检查发票状态
            if (isset($receipt_data[$cartInfo['mer_id']]) && !$cartInfo['openReceipt'])
                throw new ValidateException('该店铺不支持开发票');

            $cost = 0;
            $total_extension_one = 0;
            $total_extension_two = 0;
            //计算佣金和赠送的优惠券
            foreach ($cartInfo['list'] as $__k => $cart) {
                $cartIds[] = $cart['cart_id'];
                $giveCouponIds = array_merge($giveCouponIds, $cart['product']['give_coupon_ids'] ?: []);
                $cost = bcadd(bcmul($orderType == 2 ? $cart['productPresellAttr']['cost'] : $cart['productAttr']['cost'], $cart['cart_num'], 2), $cost, 2);
                $extension_one = 0;
                $extension_two = 0;
                if ($ex) {
                    //预售订单
                    if ($orderType == 2) {
                        $_payPrice = $cartInfo['order']['pay_price'];
                        $rate = $cart['productPresell']['presell_type'] == 2 ? bcdiv($cart['productPresellAttr']['down_price'], $cart['productPresellAttr']['presell_price'], 3) : 1;
                        $one_price = $_payPrice > 0 ? bcdiv($_payPrice, $cart['cart_num'], 2) : 0;
                        if ($spreadUid && $cart['productPresellAttr']['bc_extension_one'] > 0) {
                            $org_extension = $cart['productPresellAttr']['bc_extension_one'];
                            if ($spreadUser->brokerage_level > 0 && $spreadUser->brokerage && $spreadUser->brokerage->extension_one_rate > 0) {
                                $org_extension = bcmul($org_extension, 1 + $spreadUser->brokerage->extension_one_rate, 2);
                            }
                            $_extension_one = bcmul($rate, $org_extension, 3);
                            $presell_extension_one = 0;
                            if ($cart['true_price'] > 0) {
                                $extension_one = bcmul(bcdiv($one_price, $cart['productPresellAttr']['down_price'], 3), $_extension_one, 2);
                            }
                            if ($rate < 1) {
                                $presell_extension_one = bcmul(1 - $rate, $org_extension, 2);
                            }
                            $cartList[$k]['list'][$__k]['final_extension_one'] = bcmul($extension_one, $cart['cart_num'], 2);
                            $extension_one = bcadd($extension_one, $presell_extension_one, 2);
                            $cartList[$k]['list'][$__k]['presell_extension_one'] = bcmul($presell_extension_one, $cart['cart_num'], 2);
                        }
                        if ($topUid && $cart['productPresellAttr']['bc_extension_two'] > 0) {
                            $org_extension = $cart['productPresellAttr']['bc_extension_two'];
                            if ($topUser->brokerage_level > 0 && $topUser->brokerage && $topUser->brokerage->extension_two_rate > 0) {
                                $org_extension = bcmul($org_extension, 1 + $topUser->brokerage->extension_two_rate, 2);
                            }
                            $_extension_two = bcmul($rate, $org_extension, 2);
                            $presell_extension_two = 0;
                            if ($cart['true_price'] > 0) {
                                $extension_two = bcmul(bcdiv($one_price, $cart['productPresellAttr']['down_price'], 3), $_extension_two, 2);
                            }
                            if ($rate < 1) {
                                $presell_extension_two = bcmul(1 - $rate, $org_extension, 2);
                            }
                            $cartList[$k]['list'][$__k]['final_extension_two'] = bcmul($extension_two, $cart['cart_num'], 2);;
                            $extension_two = bcadd($extension_two, $presell_extension_two, 2);
                            $cartList[$k]['list'][$__k]['presell_extension_two'] = bcmul($presell_extension_two, $cart['cart_num'], 2);
                        }
                    } else if (!$orderType) {
                        if ($spreadUid && $cart['productAttr']['bc_extension_one'] > 0) {
                            $org_extension = $cart['productAttr']['bc_extension_one'];
                            if ($spreadUser->brokerage_level > 0 && $spreadUser->brokerage && $spreadUser->brokerage->extension_one_rate > 0) {
                                $org_extension = bcmul($org_extension, 1 + $spreadUser->brokerage->extension_one_rate, 2);
                            }
                            $extension_one = $cart['true_price'] > 0 ? bcmul(bcdiv($cart['true_price'], $cart['total_price'], 3), $org_extension, 2) : 0;

                        }
                        if ($topUid && $cart['productAttr']['bc_extension_two'] > 0) {
                            $org_extension = $cart['productAttr']['bc_extension_two'];
                            if ($topUser->brokerage_level > 0 && $topUser->brokerage && $topUser->brokerage->extension_two_rate > 0) {
                                $org_extension = bcmul($org_extension, 1 + $topUser->brokerage->extension_two_rate, 2);
                            }
                            $extension_two = $cart['true_price'] > 0 ? bcmul(bcdiv($cart['true_price'], $cart['total_price'], 3), $org_extension, 2) : 0;
                        }
                    }
                }
                $cartList[$k]['list'][$__k]['extension_one'] = $extension_one;
                $cartList[$k]['list'][$__k]['extension_two'] = $extension_two;
                $total_extension_one = bcadd($total_extension_one, bcmul($extension_one, $cart['cart_num'], 2), 2);
                $total_extension_two = bcadd($total_extension_two, bcmul($extension_two, $cart['cart_num'], 2), 2);
                $total_length += (float)$cart['productAttr']['box_long'];
                $total_width += (float)$cart['productAttr']['box_wide'];
                $total_height += (float)$cart['productAttr']['box_high'];
                $total_weight += (float)$cart['productAttr']['weight'];
            }
            if($cartInfo['order']['total_price'] >= 199){
                $cartInfo['order']['total_postage'] = 0;
                $cartInfo['order']['postage_price'] = 0;
            }
            $orderInfluencer = !empty($orderInfo['influencer']['ref_code'])
                ? $orderInfo['influencer']['ref_code']
                : ($influencer ?: 0);
            if (!$orderInfluencer) {
                foreach ($cartInfo['list'] as $cartItem) {
                    if (!empty($cartItem['influencer'])) {
                        $orderInfluencer = $cartItem['influencer'];
                        break;
                    }
                }
            }
            $price = round($cartInfo['order']['total_price'] + $cartInfo['order']['total_postage'] - $cartInfo['order']['coupon_price'], 2);
            //整理订单数据
            $_order = [
                'cartInfo' => $cartInfo,
                'activity_type' => $orderInfo['order_type'],
                'commission_rate' => (float)$merchantRepository->get($cartInfo['mer_id'])->mer_commission_rate,
                'order_type' => $cartInfo['order']['isTake'] ? 1 : 0,
                'extension_one' => $total_extension_one,
                'extension_two' => $total_extension_two,
                'order_sn' => $this->getNewOrderId(1),
                'uid' => $uid,
                'spread_uid' => $spreadUid,
                'top_uid' => $topUid,
                'is_selfbuy' => $isSelfBuy,
                'real_name' => $address['last_name'] . ' ' . $address['real_name'],
                'user_phone' => $address['phone'],
                'user_address' => $user_address,
                'cart_id' => implode(',', array_column($cartInfo['list'], 'cart_id')),
                'total_num' => $cartInfo['order']['total_num'],
                'total_price' => $price,
                'total_postage' => $cartInfo['order']['total_postage'],
                'clearance_price' => $cartInfo['order']['clearance_price'],
                'pay_postage' => $cartInfo['order']['postage_price'],
                'pay_price' => $price,
                'integral' => $cartInfo['order']['total_integral'],
                'integral_price' => $cartInfo['order']['total_integral_price'],
                'give_integral' => $cartInfo['order']['total_give_integral'],
                'mer_id' => $cartInfo['mer_id'],
                'cost' => $cost,
                'coupon_id' => implode(',', $cartInfo['order']['useCouponIds']),
                'mark' => $mark[$cartInfo['mer_id']] ?? '',
                'coupon_price' => $cartInfo['order']['coupon_price'],
                'discount_ratio' => $cartInfo['order']['influencer_discount_ratio'] ?? 0,
                'pay_type' => $pay_type,
                'order_class' => $cartInfo['list'][0]['order_class'],
                'create_time' => date("Y-m-d H:i:s"),
                'influencer' => $orderInfluencer
            ];
            $allUseCoupon = array_merge($allUseCoupon, $cartInfo['order']['useCouponIds']);
            $orderList[] = $_order;
//            $totalPostage = bcadd($totalPostage, $_order['total_postage'], 2);
            $totalPostage = $totalPostage + $_order['total_postage'];
            $total_price = $total_price + $price;
            $totalClearance = bcadd($totalClearance, $_order['clearance_price'], 2);
            $totalCost = bcadd($totalCost, $cost, 2);
            $totalNum += $cartInfo['order']['total_num'];
        }

        $groupOrder = [
            'uid' => $uid,
            'group_order_sn' => $this->getNewOrderId(2),
            'total_postage' =>$totalPostage,
            'clearance_price' =>$totalClearance,
            'total_price' => $total_price,
            'total_num' => $totalNum,
            'real_name' => $address['last_name'] . ' ' . $address['real_name'],
            'user_phone' => $address['phone'],
            'user_address' => $user_address,
            'pay_price' => $total_price,
            'coupon_price' => $orderInfo['order_coupon_price'],
            'pay_postage' => $totalPostage,
            'cost' => $totalCost,
            'pay_type' => $pay_type,
            'give_coupon_ids' => $giveCouponIds,
            'integral' => $orderInfo['order_total_integral'],
            'integral_price' => $orderInfo['order_total_integral_price'],
            'give_integral' => $orderInfo['order_total_give_integral'],
            'order_class' => $_order['order_class'],
            'total_length' => $total_length,
            'total_width' => $total_width,
            'total_height' => $total_height,
            'total_weight' => $total_weight,
            'express_id' => $orderInfo['expressId'],
            'address_id' => $address['address_id'],
            'phone_area' => $address['area_code'],
            'create_time' => date("Y-m-d H:i:s")
        ];

        $group = Db::transaction(function () use ($ex, $user, $topUid, $spreadUid, $uid, $receipt_data, $cartIds, $allUseCoupon, $groupOrder, $orderList, $orderInfo, $deposit_point,$address) {
            $storeGroupOrderRepository = app()->make(StoreGroupOrderRepository::class);
            $storeCartRepository = app()->make(StoreCartRepository::class);
            $attrValueRepository = app()->make(ProductAttrValueRepository::class);
            $productRepository = app()->make(ProductRepository::class);
            $storeOrderProductRepository = app()->make(StoreOrderProductRepository::class);
            $couponUserRepository = app()->make(StoreCouponUserRepository::class);
            $storeOrderStatusRepository = app()->make(StoreOrderStatusRepository::class);
            $userMerchantRepository = app()->make(UserMerchantRepository::class);
            $userInfo = app()->make(UserRepository::class);

            //减库存
            foreach ($orderList as $order) {
                foreach ($order['cartInfo']['list'] as $cart) {
                    if (!isset($uniqueList[$cart['productAttr']['product_id'] . $cart['productAttr']['unique']]))
                        $uniqueList[$cart['productAttr']['product_id'] . $cart['productAttr']['unique']] = true;
                    else
                        throw new ValidateException('购物车商品信息重复');
                    //本地直购减库存
                    if($order['order_class'] == 1) {
                        try {
                            if ($cart['product_type'] == '1') {
                                $attrValueRepository->descSkuStock($cart['product']['old_product_id'], $cart['productAttr']['sku'], $cart['cart_num']);
                                $productRepository->descStock($cart['product']['old_product_id'], $cart['cart_num']);
                            } else if ($cart['product_type'] == '2') {
                                $productPresellSkuRepository = app()->make(ProductPresellSkuRepository::class);
                                $productPresellSkuRepository->descStock($cart['productPresellAttr']['product_presell_id'], $cart['productPresellAttr']['unique'], $cart['cart_num']);
                                $attrValueRepository->descStock($cart['productAttr']['product_id'], $cart['productAttr']['unique'], $cart['cart_num']);
                                $productRepository->descStock($cart['product']['product_id'], $cart['cart_num']);
                            } else if ($cart['product_type'] == '3') {
                                app()->make(ProductAssistSkuRepository::class)->descStock($cart['productAssistAttr']['product_assist_id'], $cart['productAssistAttr']['unique'], $cart['cart_num']);
                                $productRepository->descStock($cart['product']['old_product_id'], $cart['cart_num']);
                                $attrValueRepository->descStock($cart['product']['old_product_id'], $cart['productAttr']['unique'], $cart['cart_num']);
                            } else if ($cart['product_type'] == '4') {
                                app()->make(ProductGroupSkuRepository::class)->descStock($cart['activeSku']['product_group_id'], $cart['activeSku']['unique'], $cart['cart_num']);
                                $productRepository->descStock($cart['product']['old_product_id'], $cart['cart_num']);
                                $attrValueRepository->descStock($cart['product']['old_product_id'], $cart['productAttr']['unique'], $cart['cart_num']);
                            } else {
                                $attrValueRepository->descStock($cart['productAttr']['product_id'], $cart['productAttr']['unique'], $cart['cart_num']);
                                $productRepository->descStock($cart['product']['product_id'], $cart['cart_num']);
                                if ($cart['integral'] && $cart['integral']['use'] > 0) {
                                    $productRepository->incIntegral($cart['product']['product_id'], $cart['integral']['use'], $cart['integral']['price']);
                                }
                            }
                        } catch (Exception $e) {
                            throw new ValidateException('库存不足');
                        }
                    }
                }
            }

            //修改购物车状态
            $storeCartRepository->updates($cartIds, [
                'is_pay' => 1
            ]);

            //使用优惠券
            if (count($allUseCoupon)) {
                $couponUserRepository->updates($allUseCoupon, [
                    'use_time' => date('Y-m-d H:i:s'),
                    'status' => 1
                ]);
            }

            if($groupOrder['order_class'] == 1){
                $groupOrder['deposit_price'] = $groupOrder['total_price'];
                $groupOrder['deposit_point'] = 1;
                $groupOrder['final_price'] = 0;
            }else{
                //创建订单
                $groupOrder['deposit_price'] = $groupOrder['total_price'] * $deposit_point;
                $groupOrder['deposit_point'] = $deposit_point;
                //尾款金额
                $groupOrder['final_price'] = $groupOrder['total_price'] - $groupOrder['deposit_price'];
            }
            $area_code = $groupOrder['phone_area'];
            unset($groupOrder['phone_area']);
            $groupOrder['create_time'] = date("Y-m-d H:i:s");
            $groupOrder = $storeGroupOrderRepository->create($groupOrder);
            $userData = [
                'phone' => $groupOrder['user_phone'],
                'area_code' => $area_code,
                'first_name' =>  $address['real_name'],
                'last_name' => $address['last_name']
            ];
            $userInfo->updateUser($groupOrder['uid'],$userData);
            $bills = [];

            if ($groupOrder['integral'] > 0) {
                $user->integral = bcsub($user->integral, $groupOrder['integral'], 0);
                app()->make(UserBillRepository::class)->decBill($user['uid'], 'integral', 'deduction', [
                    'link_id' => $groupOrder['group_order_id'],
                    'status' => 1,
                    'title' => '购买商品',
                    'number' => $groupOrder['integral'],
                    'mark' => '购买商品使用积分抵扣' . floatval($groupOrder['integral_price']) . '元',
                    'balance' => $user->integral
                ]);
                $user->save();
            }

            foreach ($orderList as $k => $order) {
                $orderList[$k]['group_order_id'] = $groupOrder->group_order_id;
            }

            $orderProduct = [];
            $orderStatus = [];
            $influencer_order = [];
            $influencerLink = app()->make(InfluencerLinkRepository::class);
            $influencerOrder = app()->make(InfluencerOrderRepository::class);
            foreach ($orderList as $order) {
                $cartInfo = $order['cartInfo'];
                unset($order['cartInfo']);
                //创建子订单
                $order['deposit_price'] = $order['total_price'] * $deposit_point;
                $order['deposit_point'] = $deposit_point;
                //尾款金额
                $order['final_price'] = $order['total_price'] - $order['deposit_price'];
                if($order['order_class'] == 1) $order['status'] = 0;
                $order['create_time'] = date("Y-m-d H:i:s");
                $_order = $this->dao->create($order);

                if ($order['integral'] > 0) {
                    $bills[] = [
                        'uid' => $uid,
                        'link_id' => $_order->order_id,
                        'pm' => 0,
                        'title' => '积分抵扣',
                        'category' => 'mer_integral',
                        'type' => 'deduction',
                        'number' => $order['integral'],
                        'balance' => $user->integral,
                        'mark' => '购买商品使用' . $order['integral'] . '积分抵扣' . floatval($order['integral_price']) . '元',
                        'mer_id' => $order['mer_id'],
                        'status' => 1,
                        'title_english' => 'Points credit',
                        'title_spanish' => 'Puntos de crédito',
                        'mark_english' => 'Purchase products for use ' . $order['integral'] . ' points credit ￥' . floatval($order['integral_price']),
                        'mark_spanish' => 'Compra de productos para el uso ' . $order['integral'] . ' puntos de crédito ￥' . floatval($order['integral_price'])
                    ];
                }


                //创建发票信息
                if (isset($receipt_data[$_order['mer_id']])) {
                    app()->make(StoreOrderReceiptRepository::class)->add($receipt_data[$_order['mer_id']], $_order);
                }

                $orderStatus[] = [
                    'order_id' => $_order->order_id,
                    'change_message' => '订单生成',
                    'change_type' => 'create'
                ];
                $product_ids = [];
                foreach ($cartInfo['list'] as $cart) {
                    $product_ids[] = $cart['product_id'];
                    $productPrice = $cart['true_price'];
                    $extension_one = $cart['extension_one'];
                    $extension_two = $cart['extension_two'];

                    //计算预售订单尾款
                    if ($cartInfo['order']['order_type'] == 2) {
                        $finalPrice = max(bcsub($cartInfo['order']['final_price'], $cartInfo['order']['coupon_price'], 2), 0);
                        $allFinalPrice = $order['order_type'] ? $finalPrice : bcadd($finalPrice, $order['pay_postage'], 2);
                        if ($cart['productPresell']['presell_type'] == 1) {
                            $productPrice = bcsub($cartInfo['order']['pay_price'], $order['pay_postage'], 2);
                        } else {
                            $productPrice = bcadd($cartInfo['order']['pay_price'], $finalPrice, 2);
                        }
                        //生成尾款订单
                        if ($cart['productPresell']['presell_type'] == 2) {
                            $presellOrderRepository = app()->make(PresellOrderRepository::class);
                            $presellOrderRepository->create([
                                'uid' => $uid,
                                'order_id' => $_order->order_id,
                                'mer_id' => $_order->mer_id,
                                'final_start_time' => $cart['productPresell']['final_start_time'],
                                'final_end_time' => $cart['productPresell']['final_end_time'],
                                'pay_price' => $allFinalPrice,
                                'presell_order_sn' => $presellOrderRepository->getNewOrderId()
                            ]);
                        }
                        app()->make(ProductPresellSkuRepository::class)->incCount($cart['source_id'], $cart['productAttr']['unique'], 'one_take');
                    }

                    $order_cart = [
                        'product' => $cart['product'],
                        'productAttr' => $cart['productAttr'],
                        'product_type' => $cart['product_type']
                    ];

                    if ($cart['product_type'] == '2') {
                        $order_cart['productPresell'] = $cart['productPresell'];
                        $order_cart['productPresellAttr'] = $cart['productPresellAttr'];
                        $order_cart['final_extension_one'] = $cart['final_extension_one'] ?? 0;
                        $order_cart['final_extension_two'] = $cart['final_extension_two'] ?? 0;
                        $order_cart['presell_extension_one'] = $cart['presell_extension_one'] ?? 0;
                        $order_cart['presell_extension_two'] = $cart['presell_extension_two'] ?? 0;
                    } else if ($cart['product_type'] == '3') {
                        $order_cart['productAssistAttr'] = $cart['productAssistAttr'];
                        $order_cart['productAssistSet'] = $cart['productAssistSet'];
                    } else if ($cart['product_type'] == '4') {
                        $order_cart['activeSku'] = $cart['activeSku'];
                    }

                    $orderProduct[] = [
                        'order_id' => $_order->order_id,
                        'cart_id' => $cart['cart_id'],
                        'uid' => $uid,
                        'product_id' => $cart['product_id'],
                        'activity_id' => $cart['source'] >= 2 ? $cart['source_id'] : $cart['product_id'],
                        'product_price' => $productPrice,
                        'extension_one' => $extension_one,
                        'extension_two' => $extension_two,
                        'product_sku' => $cart['productAttr']['unique'],
                        'product_num' => $cart['cart_num'],
                        'refund_num' => $cart['cart_num'],
                        'integral' => $cart['integral'] ? bcdiv($cart['integral']['use'], $cart['cart_num'], 0) : 0,
                        'product_type' => $cart['product_type'],
                        'cart_info' => json_encode($order_cart)
                    ];
                }

                $directInfluencer = $orderInfo['influencer'] ?? null;
                if ($directInfluencer && $_order->influencer == $directInfluencer['ref_code']) {
                    $price = (float)$_order->total_price - (float)$_order->total_postage;
                    $influencerRepository = app()->make(InfluencerRepository::class);
                    $productRates = $influencerRepository->productCommissionRates(
                        (int)$directInfluencer['influencer_id'],
                        $product_ids
                    );
                    $commission = $this->calculateInfluencerCommission(
                        $cartInfo['list'],
                        $price,
                        (float)$directInfluencer['commission_rate'],
                        $productRates
                    );
                    $visit = app()->make(UserVisitRepository::class);
                    $influencer_order[] = [
                        'order_id' => $_order->order_id,
                        'order_sn' => $_order->order_sn,
                        'pay_price' => $_order->total_price,
                        'influencer_link_id' => 0,
                        'influencer_id' => $directInfluencer['influencer_id'],
                        'attribution_type' => 2,
                        'discount_ratio' => (float)$order['discount_ratio'],
                        'product_id' => implode(',', $product_ids),
                        'commission_rate' => $commission['commission_rate'],
                        'commission_money' => $commission['commission_money'],
                        'channel' => $visit->likeContent($uid),
                        'commission_base' => $price ? $price : 0,
                        'freight_amount' => (float)$_order->total_postage ? (float)$_order->total_postage : 0,
                    ];
                } elseif ($_order->influencer) {
                    $infLink = $influencerLink->codeGet($_order->influencer);
                    $influencer = $infLink ? app()->make(InfluencerRepository::class)->get($infLink['influencer_id']) : null;
                    if (!$influencer || !in_array((int)$influencer->status, [2, 3], true)) {
                        $price = (float)$_order->total_price - (float)$_order->total_postage;
                        $influencerId = (int)($infLink['influencer_id'] ?? 0);
                        $influencerRepository = app()->make(InfluencerRepository::class);
                        $fallbackRate = isset($infLink['commission_rate'])
                            ? (float)$infLink['commission_rate']
                            : (float)($influencer['commission_rate'] ?? 0);
                        $productRates = $influencerId
                            ? $influencerRepository->productCommissionRates($influencerId, $product_ids)
                            : [];
                        $commission = $this->calculateInfluencerCommission(
                            $cartInfo['list'],
                            $price,
                            $fallbackRate,
                            $productRates
                        );
                        $visit = app()->make(UserVisitRepository::class);
                        $influencer_order[] = [
                            'order_id' => $_order->order_id,
                            'order_sn' => $_order->order_sn,
                            'pay_price' => $_order->total_price,
                            'influencer_link_id' => $infLink ? $infLink['influencer_link_id'] : 0,
                            'influencer_id' => $infLink ? $infLink['influencer_id'] : 0,
                            'attribution_type' => 1,
                            'discount_ratio' => 0,
                            'product_id' => implode(',',$product_ids),
                            'commission_rate' => $commission['commission_rate'],
                            'commission_money' => $commission['commission_money'],
                            'channel' => $visit->likeContent($uid),
                            'commission_base' => $price ? $price : 0,
                            'freight_amount' => (float)$_order->total_postage ? (float)$_order->total_postage : 0,
                        ];
                    }
                }
                $userMerchantRepository->getInfo($uid, $order['mer_id']);
                app()->make(MerchantRepository::class)->incSales($order['mer_id'], $order['total_num']);
            }

            if (count($bills) > 0) {
                app()->make(UserBillRepository::class)->insertAll($bills);
            }
            if($influencer_order){
                $influencerOrder->insertAll($influencer_order);
            }
            $storeOrderStatusRepository->insertAll($orderStatus);
            $storeOrderProductRepository->insertAll($orderProduct);
            return $groupOrder;
        });
        foreach ($cartList as $cartInfo) {
            foreach ($cartInfo['list'] as $cart) {
                if($cart['order_class'] == 1) {
                    if (($cart['productAttr']['stock'] - $cart['cart_num']) < (int)merchantConfig($cartInfo['mer_id'], 'mer_store_stock')) {
                        SwooleTaskService::merchant('notice', [
                            'type' => 'min_stock',
                            'data' => [
                                'title' => '库存不足',
                                'message' => $cart['product']['store_name'] . '(' . $cart['productAttr']['sku'] . ')库存不足',
                                'id' => $cart['product']['product_id']
                            ]
                        ], $cartInfo['mer_id']);
                    }
                }
            }
        }
        $redis = new Redis();
        $redis->connect(env('REDIS.REDIS_HOSTNAME'), env('REDIS.PORT'));
        $redis->auth(env('REDIS.REDIS_PASSWORD'));
        $redis->rPush('pay_notice:ids', $group->group_order_id);
        $param = [
            'id' => $group->group_order_id,
            'send_time' => strtotime('+8 hours')
        ];
        $redis->set("order:$group->group_order_id",json_encode($param));
        $redis->rPush('pay_notice24:ids', $group->group_order_id);

        $param5m = [
            'id' => $group->group_order_id,
            'send_time' => strtotime('+5 minute'),
            'template_id' => 'ORDER_PAYMENT_REMINDER_01_OXXO'
        ];
        $redis->set("order5m:$group->group_order_id",json_encode($param5m));
        $redis->rPush('pay_notice5m:ids', $group->group_order_id);

        $param2 = [
            'id' => $group->group_order_id,
            'send_time' => strtotime('+24 hours'),
            'template_id' => 'ORDER_PAYMENT_REMINDER_02'
        ];
        $redis->set("order24:$group->group_order_id",json_encode($param2));
        //取消订单通知
        $redis->rPush('cancel_notice:ids', $group->group_order_id);
        $param = [
            'id' => $group->group_order_id,
            'send_time' => strtotime('+13 day')
        ];
        $redis->set("cancel_order:$group->group_order_id",json_encode($param));
        queue::push(SendTemplateMessageJob::class, ['tempCode' => 'ORDER_CREATE', 'id' => $group->group_order_id]);
        return $group;
    }

    /**
     * @param $cart
     * @return string
     * @author xaboy
     * @day 2020/6/9
     */
    public function productByTempNumber($cart)
    {
        $type = $cart['product']['temp']['type'];
        $cartNum = $cart['cart_num'];
        if (!$type)
            return $cartNum;
        else if ($type == 2) {
            return bcmul($cartNum, $cart['productAttr']['volume'], 2);
        } else {
            return bcmul($cartNum, $cart['productAttr']['weight'], 2);
        }
    }

    public function cartByPrice($cart)
    {
        if($cart['order_class'] == 1){
            if ($cart['product_type'] == '2') {
                return $cart['productPresellAttr']['presell_price'];
            } else if ($cart['product_type'] == '3') {
                return $cart['productAssistAttr']['assist_price'];
            } else if ($cart['product_type'] == '4') {
                return $cart['activeSku']['active_price'];
            } else {
                return $cart['productAttr']['price'];
            }
        }else{
            return $cart['productAttr']['i_price'];
        }
    }

    public function cartByCouponPrice($cart)
    {
        if ($cart['product_type'] == '2') {
            return $cart['productPresellAttr']['final_price'];
        } else if ($cart['product_type'] == '1') {
            return 0;
        } else if ($cart['product_type'] == '3') {
            return 0;
        } else if ($cart['product_type'] == '4') {
            return 0;
        } else {
            return $cart['productAttr']['price'];
        }
    }

    public function cartByDownPrice($cart)
    {
        if ($cart['product_type'] == '2') {
            return $cart['productPresellAttr']['down_price'];
        } else {
            return 0;
        }
    }


    /**
     * @param int $uid
     * @return array
     * @author xaboy
     * @day 2020/6/10
     */
    public function userOrderNumber(int $uid)
    {

//        $all = $this->dao
//            ->search(['uid' => $uid, 'status' => -2]) //, 'paid' => 1
//            ->where('StoreOrder.is_del', 0)
//            ->count();

        //未支付定金
        //$noPay = app()->make(StoreGroupOrderRepository::class)->orderNumber($uid);
        $noPay = $this->dao
            ->search(['uid' => $uid, 'status' => 10, 'paid' => 0])
            ->where('StoreOrder.is_del', 0)
            ->count();

        //生产中
        $production = $this->dao
            ->search(['uid' => $uid, 'status' => 6, 'paid' => 2])
            ->where('StoreOrder.is_del', 0)
            ->count();

        //质检中
        $inspection = $this->dao
            ->search(['uid' => $uid, 'status' => 7, 'paid' => 2])
            ->where('StoreOrder.is_del', 0)
            ->count();

        //物流确认
        $logistics = $this->dao
            ->search(['uid' => $uid, 'status' => 8, 'paid' => 2])
            ->where('StoreOrder.is_del', 0)
            ->count();

        //待付尾款
        $balance = $this->dao
            ->search(['uid' => $uid, 'status' => 11, 'paid' => 2])
            ->where('StoreOrder.is_del', 0)
            ->count();

        //待发货
        $deliver = $this->dao
            ->search(['uid' => $uid, 'status' => 0, 'paid' => 2])
            ->where('StoreOrder.is_del', 0)
            ->count();

        //待清关
        $clearance = $this->dao
            ->search(['uid' => $uid, 'status' => 12, 'paid' => 2])
            ->where('StoreOrder.is_del', 0)
            ->count();

        //待收货
        $received = $this->dao
            ->search(['uid' => $uid, 'status' => 1, 'paid' => 2]) //1
            ->where('StoreOrder.is_del', 0)
            ->count();

        //待评价
        $evaluated = $this->dao
            ->search(['uid' => $uid, 'status' => 2, 'paid' => 2]) //1
            ->where('StoreOrder.is_del', 0)
            ->count();

        $done = $this->dao
            ->search(['uid' => $uid, 'status' => 3, 'paid' => 2]) //1
            ->where('StoreOrder.is_del', 0)
            ->count();

//        $refundend = $this->dao
//            ->search(['uid' => $uid, 'status' => -1])
//            ->where('StoreOrder.is_del', 0)
//            ->count();
        $storeRefund = app()->make(StoreRefundOrderRepository::class)->search([
            //'type' => 0,
            'uid' => $uid,
            'is_del' => 0,
        ]);
        $refundend = $storeRefund->count();

        //$refund = app()->make(StoreRefundOrderRepository::class)->getWhereCount(['uid' => $uid, 'status' => [0, 1, 2]]);
        //$orderPrice = $this->dao->search(['uid' => $uid, 'paid' => 1])->sum('pay_price');
        //$orderCount = $this->dao->search(['uid' => $uid, 'status' => -2, 'paid' => 1])->count();
        $refund = $refundend;
        $all = $deliver + $noPay + $received + $done + $refundend;
        $orderCount = $all;
        return compact('done', 'balance', 'evaluated', 'received', 'clearance', 'deliver', 'logistics', 'production', 'inspection', 'done', 'refund', 'noPay', 'orderCount', 'all' ,'refundend');
    }

    /**
     * @param $id
     * @param null $uid
     * @return array|Model|null
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author xaboy
     * @day 2020/6/10
     */
    public function getDetail($id, $uid = null)
    {
        $lang = get_multi_lang();
        $where = [];
        $with = [
            'orderProduct',
            'OrderPostage',
            'OrderClearance',
            'merchant' => function ($query) use ($lang) {
                if (strcmp($lang, 'chinese') != 0) {
                    return $query->field("mer_id,mer_name_$lang as mer_name,service_phone")->append(['services_type']);
                } else {
                    return $query->field('mer_id,mer_name,service_phone')->append(['services_type']);
                }

            }];
        if ($uid) {
            $where['uid'] = $uid;
        } else if (!$uid) {
            $with['user'] = function ($query) {
                return $query->field('uid,nickname');
            };
        }
        $order = $this->dao
            ->search($where)
            ->where('order_id', $id)
            //->where('StoreOrder.is_del', 0)
            ->with($with)
            ->append(['refund_status'])
            ->find();

        if ($order->pay_type == 9) {
            $order->storeOrderOfflie1 = StoreOrderOffline::where('order_id', $order->order_id)
                ->with('bank')
                ->where('type', 1)
                ->find();
        }

        if ($order->final_pay_type == 9) {
            $order->storeOrderOfflie2 = StoreOrderOffline::where('order_id', $order->order_id)
                ->with('bank')
                ->where('type', 2)
                ->find();
        }

        if ($order->clearance_pay_type == 9) {
            $order->storeOrderOfflie3 = StoreOrderOffline::where('order_id', $order->order_id)
                ->with('bank')
                ->where('type', 3)
                ->find();
        }

        if (!$order) {
            return null;
        }
        if ($order->activity_type == 2) {
            if ($order->presellOrder) {
                $order->presellOrder->append(['activeStatus']);
                $order->presell_price = bcadd($order->pay_price, $order->presellOrder->pay_price, 2);
            } else {
                $order->presell_price = $order->pay_price;
            }
        }

        return $order;
    }

    public function codeByDetail($code, $uid = null)
    {
        $where = [];
        if ($uid) $where['uid'] = $uid;
        return $this->dao->search($where)->where('verify_code', $code)->where('StoreOrder.is_del', 0)->with(['orderProduct', 'merchant' => function ($query) {
            return $query->field('mer_id,mer_name');
        }])->find();
    }

    public function giveIntegral($groupOrder)
    {
        if ($groupOrder->give_integral > 0) {
            app()->make(UserBillRepository::class)->incBill($groupOrder->uid, 'integral', 'lock', [
                'link_id' => $groupOrder['group_order_id'],
                'status' => 0,
                'title' => '下单赠送积分',
                'title_english' => 'Place an order and give points',
                'title_spanish' => 'Puntos de bonificación para pedidos',
                'number' => $groupOrder->give_integral,
                'mark' => '成功消费' . floatval($groupOrder['pay_price']) . '元,赠送积分' . floatval($groupOrder->give_integral),
                'mark_english' => 'Successful consumption' . floatval($groupOrder['pay_price']) . 'dollar,Bonus points' . floatval($groupOrder->give_integral),
                'mark_spanish' => 'Consumo exitoso' . floatval($groupOrder['pay_price']) . 'Dólar estadounidense,Puntos de bonificación' . floatval($groupOrder->give_integral),
                'balance' => $groupOrder->user->integral
            ]);
        }
    }

    /**
     * @param StoreOrder $order
     * @param User $user
     * @author xaboy
     * @day 2020/8/3
     */
    public function computed(StoreOrder $order, User $user)
    {
        $userBillRepository = app()->make(UserBillRepository::class);
        if ($order->spread_uid) {
            $spreadUid = $order->spread_uid;
            $topUid = $order->top_uid;
        } else if ($order->is_selfbuy) {
            $spreadUid = $user->uid;
            $topUid = $user->spread_uid;
        } else {
            $spreadUid = $user->spread_uid;
            $topUid = $user->top_uid;
        }
        //TODO 添加冻结佣金
        if ($order->extension_one > 0 && $spreadUid) {
            $userBillRepository->incBill($spreadUid, 'brokerage', 'order_one', [
                'link_id' => $order['order_id'],
                'status' => 0,
                'title' => '获得推广佣金',
                'number' => $order->extension_one,
                'mark' => $user['nickname'] . '成功消费' . floatval($order['pay_price']) . '元,奖励推广佣金' . floatval($order->extension_one),
                'balance' => 0
            ]);
            $userRepository = app()->make(UserRepository::class);
            $userRepository->incBrokerage($spreadUid, $order->extension_one);
//            app()->make(FinancialRecordRepository::class)->dec([
//                'order_id' => $order->order_id,
//                'order_sn' => $order->order_sn,
//                'user_info' => $userRepository->getUsername($spreadUid),
//                'user_id' => $spreadUid,
//                'financial_type' => 'brokerage_one',
//                'number' => $order->extension_one,
//            ], $order->mer_id);
        }
        if ($order->extension_two > 0 && $topUid) {
            $userBillRepository->incBill($topUid, 'brokerage', 'order_two', [
                'link_id' => $order['order_id'],
                'status' => 0,
                'title' => '获得推广佣金',
                'number' => $order->extension_two,
                'mark' => $user['nickname'] . '成功消费' . floatval($order['pay_price']) . '元,奖励推广佣金' . floatval($order->extension_two),
                'balance' => 0
            ]);
            $userRepository = app()->make(UserRepository::class);
            $userRepository->incBrokerage($topUid, $order->extension_two);
//            app()->make(FinancialRecordRepository::class)->dec([
//                'order_id' => $order->order_id,
//                'order_sn' => $order->order_sn,
//                'user_info' => $userRepository->getUsername($topUid),
//                'user_id' => $topUid,
//                'financial_type' => 'brokerage_two',
//                'number' => $order->extension_two,
//            ], $order->mer_id);
        }
    }

    /**
     * @param StoreOrder $order
     * @param User $user
     * @param string $type
     * @author xaboy
     * @day 2020/8/3
     */
    public function takeAfter(StoreOrder $order, User $user)
    {

        Db::transaction(function () use ($user, $order) {
            $this->computed($order, $user);
            //TODO 确认收货
            app()->make(StoreOrderStatusRepository::class)->status($order->order_id, 'take', '已收货');
            Queue::push(SendTemplateMessageJob::class, [
                'tempCode' => 'ORDER_TAKE_SUCCESS',
                'id' => $order->order_id
            ]);
//            Queue::push(SendSmsJob::class, [
//                'tempId' => 'TAKE_DELIVERY_CODE',
//                'id' => $order->order_id
//            ]);
            Queue::push(SendSmsJob::class, [
                'tempId' => 'ADMIN_TAKE_DELIVERY_CODE',
                'id' => $order->order_id
            ]);
            YunxinSmsService::sendMessage('TAKE_DELIVERY_CODE',$order->order_id);
            app()->make(MerchantRepository::class)->computedLockMoney($order);
            $infOrder = app()->make(InfluencerOrderRepository::class)->idFind($order->order_id);
            if(!empty($infOrder)){
                //入账
                app()->make(InfluencerOrderRepository::class)->editStatus($order->order_id,['settle_status'=>1,'settle_time'=>date('Y-m-d H:i:s')]);
                $influencerId = (int)($infOrder['influencer_id'] ?? 0);
                if (!$influencerId && $infOrder['influencer_link_id']) {
                    $linkInfo = app()->make(InfluencerLinkRepository::class)->idGet($infOrder['influencer_link_id']);
                    $influencerId = (int)($linkInfo['influencer_id'] ?? 0);
                }
                if ($influencerId) {
                    app()->make(InfluencerRepository::class)->balanceInc($influencerId,$infOrder['commission_money'],$infOrder['pay_price'],$order->order_id);
                }

            }

//            $bill = app()->make(InfluencerBillRepository::class);
//            $influencer = app()->make(InfluencerRepository::class)->idGet($linkInfo['influencer_id']);
//            $balance = (float)$influencer['balance'] + $infOrder['commission_money'];
//            $billData = [
//                'influencer_id' => $linkInfo['influencer_id'],
//                'type'      => 1,
//                'amount'    => $infOrder['commission_money'],
//                'balance'   => $balance,
//                'link_id'   => $order->order_id,
//                'create_time' => date('Y-m-d H:i:s')
//            ];
//            $bill->create($billData);

            $order->save();
        });
    }

    /**
     * @param $id
     * @param User $user
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author xaboy
     * @day 2020/6/17
     */
    public function takeOrder($id, ?User $user = null)
    {
        $order = $this->dao->search(!$user ? [] : ['uid' => $user->uid], null)->where('order_id', $id)->where('StoreOrder.is_del', 0)->find();
        if (!$order)
            throw new ValidateException('订单不存在');
        if ($order['status'] != 1 || $order['order_type'])
            throw new ValidateException('订单状态有误');
        if (!$user) $user = $order->user;
        if (!$user) {
            throw new ValidateException('用户不存在');
        }
        $order->status = 2;
        $order->verify_time = date('Y-m-d H:i:s');
        Db::transaction(function () use ($order, $user) {
            $this->takeAfter($order, $user);
            $order->save();
        });
    }

    public function deliveryOrder($id, ?User $user = null)
    {
        $order = $this->dao->search(!$user ? [] : ['uid' => $user->uid], null)->where('order_id', $id)->where('StoreOrder.is_del', 0)->find();
        if (!$order)
            return '订单不存在';
        if (!$user) $user = $order->user;
        if (!$user) {
            return '用户不存在';
        }
        $order->status = 2;
        $order->verify_time = date('Y-m-d H:i:s');
        Db::transaction(function () use ($order, $user) {
            $this->takeAfter($order, $user);
            $order->save();
        });
    }

    public function getOneOrder($id,$uid){
        $order = $this->dao->search(['uid' => $uid], null)->where('order_id', $id)->where('StoreOrder.is_del', 0)->find();
        if (!$order)
            throw new ValidateException('订单不存在');
        if ($order['status'] != 1 || $order['order_type'])
            throw new ValidateException('订单状态有误');
        if (!$uid) {
            throw new ValidateException('用户不存在');

        }
        return $order;

    }


    /**
     *  获取订单列表头部统计数据
     * @Author:Qinii
     * @Date: 2020/9/12
     * @param int|null $merId
     * @param int|null $orderType
     * @return array
     */
    public function OrderTitleNumber(?int $merId, ?int $orderType)
    {
        $where = [];
        $sysDel = $merId ? 0 : null;                    //商户删除
        if ($merId) $where['mer_id'] = $merId;          //商户订单
        if ($orderType === 0) $where['order_type'] = 0; //普通订单
        if ($orderType === 1) $where['take_order'] = 1; //已核销订单
        //1: 未支付 2: 未发货 3: 待收货 4: 待评价 5: 交易完成 6: 生产中 7: 已删除
        $all = $this->dao
            ->search($where, $sysDel)
            ->where($this->getOrderType(0))
            ->count();

        $statusAll = $all;
        $unpaid = $this->dao->search($where, $sysDel)->where($this->getOrderType(1))->count();
        $unshipped = $this->dao->search($where, $sysDel)->where($this->getOrderType(2))->count();
        $untake = $this->dao->search($where, $sysDel)->where($this->getOrderType(3))->count();
        $unevaluate = $this->dao->search($where, $sysDel)->where($this->getOrderType(4))->count();
        $complete = $this->dao->search($where, $sysDel)->where($this->getOrderType(5))->count();
        $refund = $this->dao->search($where, $sysDel)->where($this->getOrderType(6))->count();
        $del = $this->dao->search($where, $sysDel)->where($this->getOrderType(7))->count();

        $factory = $this->dao->search($where, $sysDel)->where($this->getOrderType(9))->count();
        $quality = $this->dao->search($where, $sysDel)->where($this->getOrderType(10))->count();
        $deliver = $this->dao->search($where, $sysDel)->where($this->getOrderType(11))->count();
        $final = $this->dao->search($where, $sysDel)->where($this->getOrderType(12))->count();
        $clearance = $this->dao->search($where, $sysDel)->where($this->getOrderType(13))->count();
        $refunding = $this->dao->search($where, $sysDel)->where($this->getOrderType(14))->count();
        $refundend = $this->dao->search($where, $sysDel)->where($this->getOrderType(-1))->count();

        return compact('all', 'statusAll', 'unpaid',
            'unshipped', 'untake', 'unevaluate',
            'complete', 'refund', 'del', 'factory',
            'quality', 'final', 'deliver', 'clearance','refunding','refundend');
    }

    public function orderType(array $where)
    {
        return [
            [
                'count' => $this->dao->search($where)->count(),
                'title' => '全部',
                'order_type' => -1,
            ],
            [
                'count' => $this->dao->search($where)->where('order_type', 0)->count(),
                'title' => '普通订单',
                'order_type' => 0,
            ],
            [
                'count' => $this->dao->search($where)->where('order_type', 1)->count(),
                'title' => '核销订单',
                'order_type' => 1,
            ],
        ];
    }

    /**
     * @param $status
     * @return mixed
     * @author Qinii
     */
    public function getOrderType($status)
    {
        $param['StoreOrder.is_del'] = 0;
        switch ($status) {
            case 1:
                $param['StoreOrder.paid'] = 0;
                break;    // 未支付
            case 2:
                $param['StoreOrder.paid'] = 2;
                $param['StoreOrder.status'] = 0;
                break;  // 待发货
            case 3:
                $param['StoreOrder.status'] = 1;
                break;  // 待收货
            case 4:
                $param['StoreOrder.status'] = 2;
                break;  // 待评价
            case 5:
                $param['StoreOrder.status'] = 3;
                break;  // 交易完成
            case 6:
                $param['StoreOrder.status'] = -1;
                break;  // 已退款
            case 7:
                $param['StoreOrder.is_del'] = 1;
                break;  // 已删除
            case 9:
                $param['StoreOrder.status'] = 6;
                break;  // 待生产
            case 10:
                $param['StoreOrder.status'] = 7;
                break;  // 待质检
            case 11:
                $param['StoreOrder.status'] = 8;
                break;  // 物流确认
            case 12:
                $param['StoreOrder.status'] = 11;
                break;  // 待付尾款
            case 13:
                $param['StoreOrder.status'] = 12;
                break;  // 待清关
            case 14:
                $param['StoreOrder.status'] = 14;
                break;  // 退款中
            case -1:
                $param['StoreOrder.status'] = -1;
                break;  // 退款已完成
            default:
                unset($param['StoreOrder.is_del']);
                break;  //全部
        }
        return $param;
    }

    /**
     * @param int $id
     * @param int|null $merId
     * @param int|null $re
     * @return array|Model|bool|null
     * @author Qinii
     */
    public function merDeliveryExists(int $id, ?int $merId, ?int $re = 0)
    {
        $where = ['order_id' => $id, 'is_del' => 0, 'paid' => 2];
        if ($re) $where['status'] = 0;
        if ($merId) $where['mer_id'] = $merId;
        return $this->dao->merFieldExists($where);
    }

    /**
     * TODO
     * @param int $id
     * @param int|null $merId
     * @return bool
     * @author Qinii
     * @day 2020-06-11
     */
    public function merGetDeliveryExists(int $id, ?int $merId)
    {
        $where = ['order_id' => $id, 'is_del' => 0, 'paid' => 2, 'status' => 1];
        if ($merId) $where['mer_id'] = $merId;
        return $this->dao->merFieldExists($where);
    }

    /**
     * @param int $id
     * @param int|null $merId
     * @return array|Model|null|bool
     * @author Qinii
     */
    public function merStatusExists(int $id, ?int $merId)
    {
        $where = ['order_id' => $id, 'is_del' => 0, 'paid' => 0, 'status' => 0];
        if ($merId) $where['mer_id'] = $merId;
        return $this->dao->merFieldExists($where);
    }

    public function userDelExists(int $id, ?int $merId)
    {
        $where = ['order_id' => $id, 'is_del' => 1];
        if ($merId) $where['mer_id'] = $merId;
        return $this->dao->merFieldExists($where);
    }

    /**
     * @param $id
     * @return Form
     * @author Qinii
     */
    public function form($id)
    {
        $data = $this->dao->getWhere([$this->dao->getPk() => $id], 'total_price,pay_price,total_postage,pay_postage');
        $form = Elm::createForm(Route::buildUrl('merchantStoreOrderUpdate', ['id' => $id])->build());
        $form->setRule([
            Elm::number('total_price', '订单总价', $data['total_price'])->required(),
            Elm::number('total_postage', '订单邮费', $data['total_postage'])->required(),
            Elm::number('pay_price', '实际支付金额', $data['pay_price'])->required(),
        ]);
        return $form->setTitle('修改订单');
    }

    /**
     * 修改订单状态
     * @param $id
     * @return Form
     * @author Qinii
     */
    public function statusForm($id)
    {
        $data = $this->dao->getWhere([$this->dao->getPk() => $id], 'status');
        $form = Elm::createForm(Route::buildUrl('merchantStoreOrderStatusUpdate', ['id' => $id])->build());
        $form->setRule([
            Elm::radio('status', lang('order_status'), $data['status'])
                ->setOptions([
                    ['value' => 6, 'label' => lang('in_production')],
                    ['value' => 7, 'label' => lang('production_completed')],
                ])
                ->required(),
        ]);
        return $form->setTitle(lang('modify_order_status'));
    }

    public function editStatus(int $id, $data)
    {
        $this->dao->update($id, $data);
//        $groupOrderId = $this->dao->getWhere(['order_id'=>$id],'group_order_id');
//        app()->make(StoreGroupOrderRepository::class)->updateStatus($groupOrderId['group_order_id'], 'change', '订单信息修改');
        //app()->make(StoreOrderStatusRepository::class)->status($id, 'change', '订单状态修改');
    }

    /**
     * TODO 修改订单价格
     * @param int $id
     * @param array $data
     * @author Qinii
     * @day 12/15/20
     */
    public function eidt(int $id, array $data)
    {

        /**
         * 1 计算出新的实际支付价格
         *      1.1 计算邮费
         *      1.2 计算商品总价
         * 2 修改订单信息
         * 3 计算总单数据
         * 4 修改总单数据
         * 5 修改订单商品单价
         *
         * pay_price = total_price - coupon_price + pay_postage
         */
        $order = $this->dao->get($id);
        if ($order->activity_type == 2) {
            throw new ValidateException('预售订单不支持改价');
        }
        $extension_total = (float)bcadd($order->extension_one, $order->extension_two, 2);
        $data['pay_price'] = $this->bcmathPrice($data['total_price'], $order['coupon_price'], $data['pay_postage']);
        if ($data['pay_price'] < 0) {
            throw new ValidateException('实际支付金额不能小于0');
        } else if ($data['pay_price'] < $extension_total) {
            throw new ValidateException('实际支付金额不能小于佣金' . $extension_total);
        }
        $make = app()->make(StoreGroupOrderRepository::class);
        $orderGroup = $make->dao->getWhere(['group_order_id' => $order['group_order_id']]);

        //总单总价格
        $_group['total_price'] = $this->bcmathPrice($orderGroup['total_price'], $order['total_price'], $data['total_price']);
        //总单实际支付价格
        $_group['pay_price'] = $this->bcmathPrice($orderGroup['pay_price'], $order['pay_price'], $data['pay_price']);
        //总单实际支付邮费
        $_group['pay_postage'] = $this->bcmathPrice($orderGroup['pay_postage'], $order['pay_postage'], $data['pay_postage']);
        Db::transaction(function () use ($id, $data, $orderGroup, $order, $_group) {
            $orderGroup->total_price = $_group['total_price'];
            $orderGroup->pay_price = $_group['pay_price'];
            $orderGroup->pay_postage = $_group['pay_postage'];
            $orderGroup->group_order_sn = $this->getNewOrderId(2);
            $orderGroup->save();

            $this->dao->update($id, $data);
            $this->changOrderProduct($id, $data);

            app()->make(StoreOrderStatusRepository::class)->status($id, 'change', '订单信息修改');
            if ($data['pay_price'] != $order['pay_price']) Queue::push(SendSmsJob::class, ['tempId' => 'PRICE_REVISION_CODE', 'id' => $id]);
            YunxinSmsService::sendMessage('PRICE_REVISION_CODE',$id);
        });
    }

    /**
     * TODO 改价后重新计算每个商品的单价
     * @param int $orderId
     * @param array $data
     * @author Qinii
     * @day 12/15/20
     */
    public function changOrderProduct(int $orderId, array $data)
    {
        $make = app()->make(StoreOrderProductRepository::class);
        $ret = $make->getSearch(['order_id' => $orderId])->field('order_product_id,product_num,product_price')->select();
        $count = $make->getSearch(['order_id' => $orderId])->sum('product_price');
        $_count = (count($ret->toArray()) - 1);
        $pay_price = $data['total_price'];
        foreach ($ret as $k => $item) {
            $_price = 0;
            /**
             *  比例 =  单个商品总价 / 订单原总价；
             *
             *  新的商品总价 = 比例 * 订单修改总价
             *
             *  更新数据库
             */
            if ($k == $_count) {
                $_price = $pay_price;
            } else {
                $_reta = bcdiv($item->product_price, $count, 3);
                $_price = bcmul($_reta, $data['total_price'], 2);
            }

            $item->product_price = $_price;
            $item->save();

            $pay_price = $this->bcmathPrice($pay_price, $_price, 0);
        }
    }

    /**
     * TODO 计算的重复利用
     * @param $total
     * @param $old
     * @param $new
     * @return int|string
     * @author Qinii
     * @day 12/15/20
     */
    public function bcmathPrice($total, $old, $new)
    {
        $_bcsub = bcsub($total, $old, 2);
        $_count = (bccomp($_bcsub, 0, 2) == -1) ? 0 : $_bcsub;
        $count = bcadd($_count, $new, 2);
        return (bccomp($count, 0, 2) == -1) ? 0 : $count;
    }

    /**
     * @param $id
     * @param $uid
     * @return mixed
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author xaboy
     * @day 2020/6/12
     */
    public function refundProduct($id, $uid)
    {
        $order = $this->dao->userOrder($id, $uid);
        if (!$order)
            throw new ValidateException('订单不存在');
        if (!count($order->refundProduct))
            throw new ValidateException('没有可退款商品');
        return $order->refundProduct->toArray();
    }

    /**
     * TODO
     * @param $id
     * @param $data
     * @return mixed
     * @author Qinii
     * @day 7/26/21
     */
    public function orderDumpInfo($id, $data, $merId)
    {
        $where = [
            'order_id' => $id,
        ];
        $ret = $this->dao->getWhere($where);
        $cargo = '';
        $count = 0;
        foreach ($ret->orderProduct as $item) {
//            $cargo .= $item['cart_info']['product']['store_name']. ' ' .$item['cart_info']['productAttr']['sku']  .' * ' .$item['product_num'].$item['cart_info']['product']['unit_name'].PHP_EOL;
            $count += $item['product_num'];
        }

        $data['to_name'] = $ret['real_name'];
        $data['to_tel'] = $ret['user_phone'];
        $data['to_addr'] = $ret['user_address'];
        $data['cargo'] = $cargo;
        $data['count'] = $count;
        $data['order_sn'] = $ret['order_sn'];
        return $data;
    }

    /**
     * TODO 批量发货
     * @param int $merId
     * @param array $params
     * @author Qinii
     * @day 7/26/21
     */
    public function batchDelivery(int $merId, array $params)
    {
        $count = count($params['order_id']);
        $import = app()->make(StoreImportRepository::class)->create($merId, 'delivery', $params['delivery_type']);
        $make = app()->make(StoreImportDeliveryRepository::class);
        $data = [];
        $num = 0;

        foreach ($params['order_id'] as $item) {
            $ret = $this->dao->getWhere(['order_id' => $params['order_id']]);
            $imp = [
                'order_sn' => $ret['order_sn'] ?? $item,
                'delivery_id' => $params['delivery_id'],
                'delivery_type' => $params['delivery_type'],
                'delivery_name' => $params['delivery_name'],
                'import_id' => $import['import_id'],
                'mer_id' => $merId
            ];

            if (!$ret ||
                $ret['mer_id'] != $merId ||
                $ret['is_del'] != 0 ||
                $ret['paid'] != 1 ||
                $ret['delivery_type'] != 0
            ) {
                $imp['status'] = 0;
                $imp['mark'] = '订单信息不存在或状态错误';
            } else {

                switch ($params['delivery_type']) {
                    case 4:  //电子面单
                        $dump = [
                            'temp_id' => $params['temp_id'],
                            'from_tel' => $params['from_tel'],
                            'from_addr' => $params['from_addr'],
                            'from_name' => $params['from_name'],
                            'delivery_name' => $params['delivery_name'],
                        ];
                        $dump = $this->orderDumpInfo($item, $dump, $merId);
                        try {
                            $ret = $this->dump($item, $merId, $dump);
                            $num++;
                            $imp['delivery_id'] = $ret['delivery_id'];
                            $imp['delivery_name'] = $ret['delivery_name'];
                            $imp['status'] = 1;
                        } catch (Exception $exception) {
                            $imp['status'] = 0;
                            $imp['mark'] = $exception->getMessage();
                        }
                        break;
                    default:
                        try {
                            $this->delivery($item, [
                                'delivery_id' => $params['delivery_id'],
                                'delivery_type' => $params['delivery_type'],
                                'delivery_name' => $params['delivery_name'],
                            ]);
                            $num++;
                            $imp['status'] = 1;
                        } catch (Exception $exception) {
                            $imp['status'] = 0;
                            $imp['mark'] = $exception->getMessage();
                        }
                        break;
                }

            }
            $data[] = $imp;
        }

        $_status = ($num == 0) ? -1 : (($count == $num) ? 1 : 10);
        $make->insertAll($data);
        $arr = ['count' => $count, 'success' => $num, 'status' => $_status];
        app()->make(StoreImportRepository::class)->update($import['import_id'], $arr);
    }


    /**
     * TODO 打印电子面单，组合参数
     * @param int $id
     * @param int $merId
     * @param array $data
     * @return mixed
     * @author Qinii
     * @day 7/26/21
     */
    public function dump(int $id, int $merId, array $data)
    {
        $make = app()->make(MerchantRepository::class);
        $make->checkCrmebNum($merId, 'dump');

        $data = $this->orderDumpInfo($id, $data, $merId);

        $data['com'] = $data['delivery_name'];
        $result = app()->make(CrmebServeServices::class)->express()->dump($merId, $data);
        if (!isset($result['kuaidinum'])) throw new ValidateException('打印失败');

        $delivery = [
            'delivery_type' => 4,
            'delivery_name' => $data['delivery_name'],
            'delivery_id' => $result['kuaidinum']
        ];

        $dump = [
            'delivery_name' => $delivery['delivery_name'],
            'delivery_id' => $delivery['delivery_id'],
            'from_name' => $data['from_name'],
            'order_sn' => $data['order_sn'],
            'to_name' => $data['to_name'],
        ];
        Db::transaction(function () use ($merId, $id, $delivery, $make, $dump) {
            $this->delivery($id, $delivery);
            $arr = [
                'type' => 'mer_dump',
                'num' => -1,
                'message' => '电子面单',
                'info' => $dump
            ];
            app()->make(ProductCopyRepository::class)->add($arr, $merId);
        });
        return $delivery;
    }

    /**
     * TODO 发货订单操作
     * @param $id
     * @param $data
     * @return mixed
     * @author Qinii
     * @day 7/26/21
     */
    public function delivery($id, $data)
    {
        $data['status'] = 1;
        $order = $this->dao->get($id);

        if ($data['delivery_type'] == 1) {
            $exprss = app()->make(ExpressRepository::class)->getWhere(['code' => $data['delivery_name']]);
            if (!$exprss) throw new ValidateException('快递公司不存在');
            $data['delivery_name'] = $exprss['name'];
            $change_type = 'delivery_0';
            $change_message = '订单已配送【快递名称】:' . $exprss['name'] . '; 【快递单号】：' . $data['delivery_id'];
            $temp_code = 'ORDER_POSTAGE_SUCCESS';
        }

        if ($data['delivery_type'] == 2) {
            //if (!preg_match("/^1[3456789]{1}\d{9}$/", $data['delivery_id'])) throw new ValidateException('手机号格式错误');
            $change_type = 'delivery_1';
            $change_message = '订单已配送【送货人姓名】:' . $data['delivery_name'] . '; 【手机号】：' . $data['delivery_id'];
            $temp_code = 'DELIVER_GOODS_CODE';
        }

        if ($data['delivery_type'] == 3) {
            $change_type = 'delivery_2';
            $change_message = '订单已配送【虚拟发货】';
        }

        if ($data['delivery_type'] == 4) {
            $exprss = app()->make(ExpressRepository::class)->getWhere(['code' => $data['delivery_name']]);
            if (!$exprss) throw new ValidateException('快递公司不存在');
            $data['delivery_name'] = $exprss['name'];
            $change_type = 'delivery_0';
            $change_message = '订单已配送【快递名称】:' . $exprss['name'] . '; 【快递单号】：' . $data['delivery_id'];
            $temp_code = 'ORDER_POSTAGE_SUCCESS';
        }

        $this->dao->update($id, $data);


        app()->make(StoreOrderStatusRepository::class)->status($id, $change_type, $change_message);
        YunxinSmsService::sendMessage('DELIVER_GOODS_CODE',$order->order_id);
        //Queue::push(SendSmsJob::class, ['tempId' => 'DELIVER_GOODS_CODE', 'id' => $order->order_id]);
        if (isset($temp_code)) queue::push(SendTemplateMessageJob::class, ['tempCode' => $temp_code, 'id' => $order['order_id']]);
        return $data;
    }

    public function getOne($id, ?int $merId)
    {
        $where = [$this->getPk() => $id];
        if ($merId) {
            $where['mer_id'] = $merId;
            $where['is_system_del'] = 0;
        }
        return $this->dao->getWhere($where, '*', ['user' => function ($query) {
            $query->field('uid,real_name,nickname,email,area_code');
        }, 'refundOrder' => function ($query) {
            $query->field('order_id,extension_one,extension_two,refund_price,integral')->where('status', 3);
        }, 'finalOrder',])->append(['refund_extension_one', 'refund_extension_two']);

    }

    public function getOrderStatus($id, $page, $limit)
    {
        return app()->make(StoreOrderStatusRepository::class)->search($id, $page, $limit);
    }

    public function remarkForm($id)
    {
        $data = $this->dao->get($id);
        $form = Elm::createForm(Route::buildUrl('merchantStoreOrderRemark', ['id' => $id])->build());
        $form->setRule([
            Elm::text('remark', lang('notes'), $data['remark'])->required(),
        ]);
        return $form->setTitle(lang('modify_notes'));
    }

    public function adminMarkForm($id)
    {
        $data = $this->dao->get($id);
        $form = Elm::createForm(Route::buildUrl('systemMerchantOrderMark', ['id' => $id])->build());
        $form->setRule([
            Elm::text('admin_mark', lang('notes'), $data['admin_mark'])->required(),
        ]);
        return $form->setTitle(lang('modify_notes'));
    }

    /**
     * TODO 平台每个商户的订单列表
     * @param $where
     * @param $page
     * @param $limit
     * @return array
     * @author Qinii
     * @day 2020-06-15
     */
    public function adminMerGetList($where, $page, $limit)
    {
        //$where['paid'] = 1;
        $query = $this->dao->search($where, null);
        $count = $query->count();
        $list = $query->with([
            'merchant' => function ($query) {
                $query->field('mer_id,mer_name,is_trader');
            },
            'groupOrder' => function ($query) {
                $query->field('group_order_id,group_order_sn');
            },
            'finalOrder',
            'OrderQualityInfo',
            'OrderPostage',
            'OrderOffline'
        ])->page($page, $limit)
            ->select()
            ->append(['refund_extension_one', 'refund_extension_two'])
            ->each(function ($item) {
                $item->url = StoreOrderQualityInfo::where('order_id', $item->order_id)->column('url');
                $type = StoreOrderRepository::PAY_TYPE_A;
                $item->pay_type = $type[$item->pay_type];
            });

        return compact('count', 'list');
    }

    public function reconList($where, $page, $limit)
    {
        $ids = app()->make(MerchantReconciliationOrderRepository::class)->getIds($where);
        $query = $this->dao->search([], null)->whereIn('order_id', $ids);
        $count = $query->count();
        $list = $query->with(['orderProduct'])->page($page, $limit)->select()->each(function ($item) {
            //(实付金额 - 一级佣金 - 二级佣金) * 抽成
            $commission_rate = ($item['commission_rate'] / 100);
            //佣金
            $_order_extension = bcadd($item['extension_one'], $item['extension_two'], 3);
            //手续费 =  (实付金额 - 一级佣金 - 二级佣金) * 比例
            $_order_rate = bcmul(bcsub($item['pay_price'], $_order_extension, 3), $commission_rate, 3);
            $item['order_extension'] = round($_order_extension, 2);
            $item['order_rate'] = round($_order_rate, 2);
            return $item;
        });

        return compact('count', 'list');
    }

    /**
     * @param array $where
     * @param $page
     * @param $limit
     * @return array
     * @author Qinii
     */
    public function merchantGetList(array $where, $page, $limit)
    {
        $status = $where['status'];
        unset($where['status']);
        $query = $this->dao->search($where)
            ->where($this->getOrderType($status))
            ->with([
                'orderProduct',
                'OrderPostage',
                'merchant' => function ($query) {
                    $query->field('mer_id,mer_name');
                },
                'verifyService' => function ($query) {
                    $query->field('service_id,nickname');
                },
                'finalOrder',
                'groupUser.groupBuying',
                'TopSpread' => function ($query) {
                    $query->field('uid,nickname,avatar');
                },
                'spread' => function ($query) {
                    $query->field('uid,nickname,avatar');
                },
            ]);
        $count = $query->count();
        $list = $query->page($page, $limit)
            ->select()
            ->append(['refund_extension_one', 'refund_extension_two'])
            ->each(function ($item) {

                if ($item->pay_type == 9) {
                    $item->storeOrderOfflie1 = StoreOrderOffline::where('order_id', $item->order_id)
                        ->with('bank')
                        ->where('type', 1)
                        ->find();
                }

                if ($item->final_pay_type == 9) {
                    $item->storeOrderOfflie2 = StoreOrderOffline::where('order_id', $item->order_id)
                        ->with('bank')
                        ->where('type', 2)
                        ->find();
                }

                if ($item->clearance_pay_type == 9) {
                    $item->storeOrderOfflie3 = StoreOrderOffline::where('order_id', $item->order_id)
                        ->with('bank')
                        ->where('type', 3)
                        ->find();
                }
                $item->url = StoreOrderQualityInfo::where('order_id', $item->order_id)->column('url');
                $type = StoreOrderRepository::PAY_TYPE_A;
                $item->pay_type_name = $type[$item->pay_type];
            })->toArray();
        $attrValue = app()->make(ProductAttrValueRepository::class);
        foreach ($list as $k=>$v){
            if(!$v['orderProduct']) continue;
            foreach ($v['orderProduct'] as $i=>$j){
                $attr = $attrValue->getSearch(['unique'=>$j['product_sku']])->find();
                if($attr){
                    $list[$k]['orderProduct'][$i]['bar_code'] = $attr['bar_code'];
                    $list[$k]['orderProduct'][$i]['cart_info']['productAttr']['sku'] = $attr['sku_spanish'];
                }else{
                    $list[$k]['orderProduct'][$i]['bar_code'] = '';
                }
            }
        }
        return compact('count', 'list');
    }

    /**
     * TODO 平台总的订单列表
     * @param array $where
     * @param $page
     * @param $limit
     * @return array
     * @author Qinii
     * @day 2020-06-15
     */
    public function adminGetList(array $where, $page, $limit)
    {
        $status = $where['status'];
        unset($where['status']);
        $where = array_filter($where);
        $query = $this->dao->search($where, null)->where($this->getOrderType($status))
            ->with([
                'orderProduct',
                'OrderPostage',
                'merchant' => function ($query) {
                    return $query->field('mer_id,mer_name,is_trader');
                },
                'verifyService' => function ($query) {
                    return $query->field('service_id,nickname');
                },
                'groupOrder' => function ($query) {
                    $query->field('group_order_id,group_order_sn,pay_error_msg');
                },
                'finalOrder',
                'groupUser.groupBuying',
                'TopSpread' => function ($query) {
                    $query->field('uid,nickname,avatar');
                },
                'spread' => function ($query) {
                    $query->field('uid,nickname,avatar');
                },
            ]);
        $count = $query->count();
        $list = $query->page($page, $limit)
            ->select()
            ->append(['refund_extension_one', 'refund_extension_two'])
            ->each(function ($item) {

                if ($item->pay_type == 9) {
                    $item->storeOrderOfflie1 = StoreOrderOffline::where('order_id', $item->order_id)
                        ->with('bank')
                        ->where('type', 1)
                        ->find();
                }

                if ($item->final_pay_type == 9) {
                    $item->storeOrderOfflie2 = StoreOrderOffline::where('order_id', $item->order_id)
                        ->with('bank')
                        ->where('type', 2)
                        ->find();
                }

                if ($item->clearance_pay_type == 9) {
                    $item->storeOrderOfflie3 = StoreOrderOffline::where('order_id', $item->order_id)
                        ->with('bank')
                        ->where('type', 3)
                        ->find();
                }
                $item->url = StoreOrderQualityInfo::where('order_id', $item->order_id)->column('url');
                $type = StoreOrderRepository::PAY_TYPE_A;
                $item->pay_type_name = $type[$item->pay_type];


            })->toArray();
        $attrValue = app()->make(ProductAttrValueRepository::class);
        foreach ($list as $k=>$v){
            if(!$v['orderProduct']) continue;
            foreach ($v['orderProduct'] as $i=>$j){
                $attr = $attrValue->getSearch(['unique'=>$j['product_sku']])->find();
                if($attr){
                    $list[$k]['orderProduct'][$i]['bar_code'] = $attr['bar_code'];
                    $list[$k]['orderProduct'][$i]['cart_info']['productAttr']['sku'] = $attr['sku_spanish'];
                }else{
                    $list[$k]['orderProduct'][$i]['bar_code'] = '';
                }
            }
        }
        return compact('count', 'list');
    }

    public function getStat(array $where, $status)
    {
        unset($where['status']);
        $where = array_filter($where);
        $make = app()->make(StoreRefundOrderRepository::class);
        $presellOrderRepository = app()->make(PresellOrderRepository::class);

        //退款订单id
        //$orderId = $this->dao->search($where)->where($this->getOrderType($status))->column('order_id');
        $orderId = $this->dao->search($where)->where('StoreOrder.status','in','-1,14')->column('order_id');
        //退款订单数
        $refundCount = count($orderId);
        //退款金额
        //$orderRefund = $make->refundPirceByOrder($orderId);
        $orderRefund = $this->dao->search($where)->where('StoreOrder.status','in','-1,14')->sum('StoreOrder.pay_price');
        //实际支付订单数量                                                 ↓ 原  ->where('paid', 1)    22-06-13  blue改
        $all = $this->dao->search($where, null)->where($this->getOrderType($status))->count();

        $countPay = 0; //实际支付金额
        $wechatPay = 0;  //PayPal支付金额
        $banclPay = 0;  //余额支付金额
        $aliPay = 0;   //Mercado Pago支付金额

        /*
        25-11-13改
        //PayPal支付 定金部分
        $wechatPay += (float)$this->dao->search($where)->where($this->getOrderType($status))->where('pay_type',7)->where('pay_time','>',0)->sum('deposit_price');
        //余额支付 定金部分
        $banclPay += (float)$this->dao->search($where)->where($this->getOrderType($status))->where('pay_type',0)->where('pay_time','>',0)->sum('deposit_price');
        //Mercado Pago支付 定金部分
        $aliPay += (float)$this->dao->search($where)->where($this->getOrderType($status))->where('pay_type',8)->where('pay_time','>',0)->sum('deposit_price');
        //实际支付金额 定金部分
        $countPay += (float)$this->dao->search($where)->where($this->getOrderType($status))->where('pay_time','>',0)->sum('deposit_price');

        //PayPal支付 尾款部分
        $wechatPay += (float)$this->dao->search($where)->where($this->getOrderType($status))->where('final_pay_type',7)->where('final_pay_time','>',0)->sum('final_price');
        //余额支付 尾款部分
        $banclPay += (float)$this->dao->search($where)->where($this->getOrderType($status))->where('final_pay_type',0)->where('final_pay_time','>',0)->sum('final_price');
        //Mercado Pago支付 尾款部分
        $aliPay += (float)$this->dao->search($where)->where($this->getOrderType($status))->where('final_pay_type',8)->where('final_pay_time','>',0)->sum('final_price');
        //实际支付金额 尾款部分
        $countPay += (float)$this->dao->search($where)->where($this->getOrderType($status))->where('final_pay_time','>',0)->sum('final_price');

        //PayPal支付 邮费部分
        $wechatPay += (float)$this->dao->search($where)->where($this->getOrderType($status))->where('final_pay_type',7)->where('final_pay_time','>',0)->sum('total_postage');
        //余额支付 邮费部分
        $banclPay += (float)$this->dao->search($where)->where($this->getOrderType($status))->where('final_pay_type',0)->where('final_pay_time','>',0)->sum('total_postage');
        //Mercado Pago支付 邮费部分
        $aliPay += (float)$this->dao->search($where)->where($this->getOrderType($status))->where('final_pay_type',8)->where('final_pay_time','>',0)->sum('total_postage');
        //实际支付金额 邮费部分
        $countPay += (float)$this->dao->search($where)->where($this->getOrderType($status))->where('final_pay_time','>',0)->sum('total_postage');

        //PayPal支付 清关部分
        $wechatPay += (float)$this->dao->search($where)->where($this->getOrderType($status))->where('clearance_pay_type',7)->where('clearance_pay_time','>',0)->sum('clearance_price');
        //余额支付 清关部分
        $banclPay += (float)$this->dao->search($where)->where($this->getOrderType($status))->where('clearance_pay_type',0)->where('clearance_pay_time','>',0)->sum('clearance_price');
        //Mercado Pago支付 清关部分
        $aliPay += (float)$this->dao->search($where)->where($this->getOrderType($status))->where('clearance_pay_type',8)->where('clearance_pay_time','>',0)->sum('clearance_price');
        //实际支付金额 清关部分
        $countPay += (float)$this->dao->search($where)->where($this->getOrderType($status))->where('clearance_pay_time','>',0)->sum('clearance_price');

         * /
        /*
        //实际支付订单金额
        $countQuery = $this->dao->search($where)->where($this->getOrderType($status))->where('paid', 1);
        $countOrderId = $countQuery->column('order_id');
        $countPay1 = $countQuery->sum('StoreOrder.pay_price');
        $countPay2 = $presellOrderRepository->search(['paid' => 1, 'order_ids' => $countOrderId])->sum('pay_price');
        $countPay = bcadd($countPay1, $countPay2, 2);

        //余额支付
        $banclQuery = $this->dao->search(array_merge($where, ['paid' => 1, 'pay_type' => 0]))->where($this->getOrderType($status));
        $banclOrderId = $banclQuery->column('order_id');
        $banclPay1 = $banclQuery->sum('StoreOrder.pay_price');
        $banclPay2 = $presellOrderRepository->search(['pay_type' => [0], 'paid' => 1, 'order_ids' => $banclOrderId])->sum('pay_price');
        $banclPay = bcadd($banclPay1, $banclPay2, 2);

        //paypal金额
        $wechatQuery = $this->dao
            ->search($where)
            ->where($this->getOrderType($status))
            ->where('paid', 1)
            ->where('pay_type', 7);
        $wechatOrderId = $wechatQuery->column('order_id');
        $wechatPay1 = $wechatQuery->sum('StoreOrder.pay_price');
        $wechatPay2 = $presellOrderRepository->search(['pay_type' => 7, 'paid' => 1, 'order_ids' => $wechatOrderId])->sum('pay_price');
        $wechatPay = bcadd($wechatPay1, $wechatPay2, 2);

        //Mercado Pago金额
        $aliQuery = $this->dao->search($where)
            ->where($this->getOrderType($status))
            ->where('paid', 1)
            ->where('pay_type', 8);
        $aliOrderId = $aliQuery->column('order_id');
        $aliPay1 = $aliQuery->sum('StoreOrder.pay_price');
        $aliPay2 = $presellOrderRepository->search(['pay_type' => 8, 'paid' => 1, 'order_ids' => $aliOrderId])->sum('pay_price');
        $aliPay = bcadd($aliPay1, $aliPay2, 2);
        */

        //已支付
        $paySuccess = (float)$this->dao->search($where)->where($this->getOrderType($status))->where('paid',2)->sum('StoreOrder.pay_price');
        $paySuccessCount = $this->dao->search($where)->where($this->getOrderType($status))->where('paid',2)->count();

        //待支付
        $payFail = (float)$this->dao->search($where)->where($this->getOrderType($status))->where('paid',0)->sum('StoreOrder.pay_price');
        $payFailCount = $this->dao->search($where)->where($this->getOrderType($status))->where('paid',0)->count();

        //支付完成率
        $percentage = $all == 0 ? 0 : round(($paySuccessCount / $all) * 100 , 2);


        //Paypal
        $paypalPrice = (float)$this->dao->search($where)->where($this->getOrderType($status))->where('pay_type',7)->where('paid',2)->sum('StoreOrder.pay_price');
        $paypalFail = (float)$this->dao->search($where)->where($this->getOrderType($status))->where('pay_type',7)->where('paid',0)->sum('StoreOrder.pay_price');
        $paypalCount = $this->dao->search($where)->where($this->getOrderType($status))->where('pay_type',7)->count();
        $paypalPercent = $paySuccess == 0 ? '0%' : round(($paypalPrice / $paySuccess) * 100, 2) . '%';

        //Visa&Master
        $cardPrice = (float)$this->dao->search($where)->where($this->getOrderType($status))->where('pay_type',10)->where('paid',2)->sum('StoreOrder.pay_price');
        $cardFail = (float)$this->dao->search($where)->where($this->getOrderType($status))->where('pay_type',10)->where('paid',0)->sum('StoreOrder.pay_price');
        $cardCount = $this->dao->search($where)->where($this->getOrderType($status))->where('pay_type',10)->count();
        $cardPercent = $paySuccess == 0 ? '0%' : round(($cardPrice / $paySuccess) * 100, 2) . '%';

        //OXXO
        $oxxoPrice = (float)$this->dao->search($where)->where($this->getOrderType($status))->where('pay_type',11)->where('paid',2)->sum('StoreOrder.pay_price');
        $oxxoFail = (float)$this->dao->search($where)->where($this->getOrderType($status))->where('pay_type',11)->where('paid',0)->sum('StoreOrder.pay_price');
        $oxxoCount = $this->dao->search($where)->where($this->getOrderType($status))->where('pay_type',11)->count();
        $oxxoPercent = $paySuccess == 0 ? '0%' : round(($oxxoPrice / $paySuccess) * 100, 2) . '%';

        //Mercado Page
        $mercadoPrice = (float)$this->dao->search($where)->where($this->getOrderType($status))->where('pay_type',8)->where('paid',2)->sum('StoreOrder.pay_price');
        $mercadoFail = (float)$this->dao->search($where)->where($this->getOrderType($status))->where('pay_type',8)->where('paid',0)->sum('StoreOrder.pay_price');
        $mercadoCount = $this->dao->search($where)->where($this->getOrderType($status))->where('pay_type',8)->count();
        $mercadoPercent = $paySuccess == 0 ? '0%' : round(($mercadoPrice / $paySuccess) * 100, 2) . '%';

        //SPEI
        $speiPrice = (float)$this->dao->search($where)->where($this->getOrderType($status))->where('pay_type',9)->where('paid',2)->sum('StoreOrder.pay_price');
        $speiFail = (float)$this->dao->search($where)->where($this->getOrderType($status))->where('pay_type',9)->where('paid',0)->sum('StoreOrder.pay_price');
        $speiCount = $this->dao->search($where)->where($this->getOrderType($status))->where('pay_type',9)->count();
        $speiPercent = $paySuccess == 0 ? '0%' : round(($speiPrice / $paySuccess) * 100, 2) . '%';

        //Balance
        $balancePrice = (float)$this->dao->search($where)->where($this->getOrderType($status))->where('pay_type',0)->where('paid',2)->sum('StoreOrder.pay_price');
        $balanceFail = (float)$this->dao->search($where)->where($this->getOrderType($status))->where('pay_type',0)->where('paid',0)->sum('StoreOrder.pay_price');
        $balanceCount = $this->dao->search($where)->where($this->getOrderType($status))->where('pay_type',0)->count();
        $balancePercent = $paySuccess == 0 ? '0%' : round(($balancePrice / $paySuccess) * 100,2, 2) . '%';

        //GooglePay
        $googlePrice = (float)$this->dao->search($where)->where($this->getOrderType($status))->where('pay_type',12)->where('paid',2)->sum('StoreOrder.pay_price');
        $googleFail = (float)$this->dao->search($where)->where($this->getOrderType($status))->where('pay_type',12)->where('paid',0)->sum('StoreOrder.pay_price');
        $googleCount = $this->dao->search($where)->where($this->getOrderType($status))->where('pay_type',12)->count();
        $googlePercent = $paySuccess == 0 ? '0%' : round(($googlePrice / $paySuccess) * 100,2, 2) . '%';

        //ApplePay
        $applePrice = (float)$this->dao->search($where)->where($this->getOrderType($status))->where('pay_type',13)->where('paid',2)->sum('StoreOrder.pay_price');
        $appleFail = (float)$this->dao->search($where)->where($this->getOrderType($status))->where('pay_type',13)->where('paid',0)->sum('StoreOrder.pay_price');
        $appleCount = $this->dao->search($where)->where($this->getOrderType($status))->where('pay_type',13)->count();
        $applePercent = $paySuccess == 0 ? '0%' : round(($applePrice / $paySuccess) * 100,2, 2) . '%';

        $stat = [
            [
                'title' => lang('have_paid'),
                'className' => 'el-icon-s-goods',
                'count' => lang('all_order_num') . ': ' . $paySuccessCount,
                'field' => lang('piece'),
                'name' => lang('total_money') . ': ' . $paySuccess
            ],
            [
                'title' => lang('unpaid'),
                'className' => 'el-icon-s-order',
                'count' => lang('all_order_num') . ': ' . $payFailCount,
                'field' => lang('yuan'),
                'name' => lang('total_money') . ': ' . $payFail
            ],
            [
                'title' => lang('pay_percent'),
                'className' => 'el-icon-s-cooperation',
                'count' => $percentage . '%',
                'field' => lang('yuan'),
                'name' => ' 　' //lang('refunded_amount')
            ],
            [
                'title' => lang('refunded'),
                'className' => 'el-icon-s-cooperation',
                'count' => lang('all_order_num') . ': ' . $refundCount,
                'field' => lang('yuan'),
                'name' => lang('total_money') . ': ' . $orderRefund
            ],
            [
                'title' => 'Visa&Master',
                'className' => 'el-icon-s-finance',
                'count' => lang('order_number') . ': ' . $cardCount,
                'field' => lang('yuan'),
                'name' => lang('amount_paid') . ': ' . $cardPrice,
                'price' => lang('amount_be_paid') . ': ' . $cardFail,
                'percent' => lang('payment_proportion') . ': ' . $cardPercent
            ],
            [
                'title' => 'OXXO',
                'className' => 'el-icon-s-finance',
                'count' => lang('order_number') . ': ' . $oxxoCount,
                'field' => lang('yuan'),
                'name' => lang('amount_paid') . ': ' . $oxxoPrice,
                'price' => lang('amount_be_paid') . ': ' . $oxxoFail,
                'percent' => lang('payment_proportion') . ': ' . $oxxoPercent
            ],
            [
                'title' => 'Mercado Pago',
                'className' => 'el-icon-s-finance',
                'count' => lang('order_number') . ': ' . $mercadoCount,
                'field' => lang('yuan'),
                'name' => lang('amount_paid') . ': ' . $mercadoPrice,
                'price' => lang('amount_be_paid') . ': ' . $mercadoFail,
                'percent' => lang('payment_proportion') . ': ' . $mercadoPercent
            ],
            [
                'title' => 'PayPal',
                'className' => 'el-icon-s-finance',
                'count' => lang('order_number') . ': ' . $paypalCount,
                'field' => lang('yuan'),
                'name' => lang('amount_paid') . ': ' . $paypalPrice,
                'price' => lang('amount_be_paid') . ': ' . $paypalFail,
                'percent' => lang('payment_proportion') . ': ' . $paypalPercent
            ],
            [
                'title' => 'SPEI',
                'className' => 'el-icon-s-finance',
                'count' => lang('order_number') . ': ' . $speiCount,
                'field' => lang('yuan'),
                'name' => lang('amount_paid') . ': ' . $speiPrice,
                'price' => lang('amount_be_paid') . ': ' . $speiFail,
                'percent' => lang('payment_proportion') . ': ' . $speiPercent
            ],
            [
                'title' => 'Balance',
                'className' => 'el-icon-s-finance',
                'count' => lang('order_number') . ': ' . $balanceCount,
                'field' => lang('yuan'),
                'name' => lang('amount_paid') . ': ' . $balancePrice,
                'price' => lang('amount_be_paid') . ': ' . $balanceFail,
                'percent' => lang('payment_proportion') . ': ' . $balancePercent
            ],
            [
                'title' => 'GooglePay',
                'className' => 'el-icon-s-finance',
                'count' => lang('order_number') . ': ' . $googleCount,
                'field' => lang('yuan'),
                'name' => lang('amount_paid') . ': ' . $googlePrice,
                'price' => lang('amount_be_paid') . ': ' . $googleFail,
                'percent' => lang('payment_proportion') . ': ' . $googlePercent
            ],
            [
                'title' => 'ApplePay',
                'className' => 'el-icon-s-finance',
                'count' => lang('order_number') . ': ' . $appleCount,
                'field' => lang('yuan'),
                'name' => lang('amount_paid') . ': ' . $applePrice,
                'price' => lang('amount_be_paid') . ': ' . $appleFail,
                'percent' => lang('payment_proportion') . ': ' . $applePercent
            ]
        ];
        return $stat;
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
     * @day 2020/6/10
     */
    public function getList(array $where, $page, $limit)
    {
        $lang = get_multi_lang();
        $sort = 'pay_time';
        if($where['status'] == -1){
            $sort = 'refund_time';
        }
        $query = $this->dao
            ->search($where)
            ->where('StoreOrder.is_del', 0);

        $count = $query->count();
        $list = $query->with(['orderProduct', 'presellOrder', 'merchant' => function ($query) use ($lang) {
            if (strcmp($lang, 'chinese') != 0)
                $query->field("mer_id,mer_name_$lang as mer_name");
            else
                $query->field('mer_id,mer_name');
        }])
            ->page($page, $limit)
            ->order("$sort DESC")
            ->append(['refund_status'])
            ->select();
        $groupOrder = app()->make(StoreGroupOrderRepository::class);
        foreach ($list as $order) {
            if ($order->activity_type == 2) {
                if ($order->presellOrder) {
                    $order->presellOrder->append(['activeStatus']);
                    $order->presell_price = bcadd($order->pay_price, $order->presellOrder->pay_price, 2);
                } else {
                    $order->presell_price = $order->pay_price;
                }
            }

            if ($order->pay_type == 9) {
                $order->storeOrderOfflie1 = StoreOrderOffline::where('order_id', $order->order_id)
                    ->where('type', 1)
                    ->find();
            }

            if ($order->final_pay_type == 9) {
                $order->storeOrderOfflie2 = StoreOrderOffline::where('order_id', $order->order_id)
                    ->where('type', 2)
                    ->find();
            }

            if ($order->clearance_pay_type == 9) {
                $order->storeOrderOfflie3 = StoreOrderOffline::where('order_id', $order->order_id)
                    ->where('type', 3)
                    ->find();
            }

            if (strcmp($lang, 'chinese') != 0)
                $order->refund_return = $order["refund_return_$lang"];

            if($order->split == 1){
                $child = $this->dao
                    ->search([])
                    ->where('StoreOrder.is_del', 0)
                    ->where('StoreOrder.p_order_sn', $order->order_sn);

                $order->child = $child->with(['orderProduct', 'presellOrder', 'merchant' => function ($child) use ($lang) {
                    if (strcmp($lang, 'chinese') != 0)
                        $child->field("mer_id,mer_name_$lang as mer_name");
                    else
                        $child->field('mer_id,mer_name');
                }])
                    ->order("$sort DESC")
                    ->append(['refund_status'])
                    ->select();
                $total_price = 0;
                $total_num = 0;
                foreach ($order->child as $k=>$v){
                    $total_price = $total_price + (int)$v['total_price'];
                    $total_num = $total_num + (int)$v['total_num'];
                }
                $order->total_price = $total_price;
                $order->total_num = $total_num;

                if($where['status'] == -2){
                    $group = $groupOrder->getOne($order->group_order_id);
                    $order->order_sn = $group->group_order_sn;
                    $order->p_order_sn = $group->group_order_sn;
                }
            }else{
                $order->child = [];
            }

        }

        return compact('list', 'count');
    }

    public function getCancel(array $where, $page, $limit)
    {
        $lang = get_multi_lang();
        $sort = 'pay_time';
        unset($where['status']);
        $where['is_del'] = 1;
        $query = $this->dao
            ->search($where);

        $count = $query->count();
        $list = $query->with(['orderProduct', 'presellOrder', 'merchant' => function ($query) use ($lang) {
            if (strcmp($lang, 'chinese') != 0)
                $query->field("mer_id,mer_name_$lang as mer_name");
            else
                $query->field('mer_id,mer_name');
        }])
            ->page($page, $limit)
            ->order("$sort DESC")
            ->append(['refund_status'])
            ->select();
        $groupOrder = app()->make(StoreGroupOrderRepository::class);
        foreach ($list as $order) {
            if ($order->activity_type == 2) {
                if ($order->presellOrder) {
                    $order->presellOrder->append(['activeStatus']);
                    $order->presell_price = bcadd($order->pay_price, $order->presellOrder->pay_price, 2);
                } else {
                    $order->presell_price = $order->pay_price;
                }
            }

            if ($order->pay_type == 9) {
                $order->storeOrderOfflie1 = StoreOrderOffline::where('order_id', $order->order_id)
                    ->where('type', 1)
                    ->find();
            }

            if ($order->final_pay_type == 9) {
                $order->storeOrderOfflie2 = StoreOrderOffline::where('order_id', $order->order_id)
                    ->where('type', 2)
                    ->find();
            }

            if ($order->clearance_pay_type == 9) {
                $order->storeOrderOfflie3 = StoreOrderOffline::where('order_id', $order->order_id)
                    ->where('type', 3)
                    ->find();
            }

            if (strcmp($lang, 'chinese') != 0)
                $order->refund_return = $order["refund_return_$lang"];

            if($order->split == 1){
                $child = $this->dao
                    ->search([])
                    ->where('StoreOrder.p_order_sn', $order->order_sn);

                $order->child = $child->with(['orderProduct', 'presellOrder', 'merchant' => function ($child) use ($lang) {
                    if (strcmp($lang, 'chinese') != 0)
                        $child->field("mer_id,mer_name_$lang as mer_name");
                    else
                        $child->field('mer_id,mer_name');
                }])
                    ->order("$sort DESC")
                    ->append(['refund_status'])
                    ->select();
                $total_price = 0;
                $total_num = 0;
                foreach ($order->child as $k=>$v){
                    $total_price = $total_price + (int)$v['total_price'];
                    $total_num = $total_num + (int)$v['total_num'];
                }
                $order->total_price = $total_price;
                $order->total_num = $total_num;

                if($where['status'] == -2){
                    $group = $groupOrder->getOne($order->group_order_id);
                    $order->order_sn = $group->group_order_sn;
                    $order->p_order_sn = $group->group_order_sn;
                }
            }else{
                $order->child = [];
            }

        }

        return compact('list', 'count');
    }

    public function userList($uid, $page, $limit)
    {
        $query = $this->dao->search([
            'uid' => $uid,
            'paid' => 2
        ]);
        $count = $query->count();
        $list = $query->page($page, $limit)->select();
        return compact('count', 'list');
    }

    public function getOrderList()
    {
        return $this->dao->getOrderList();
        $query = $this->dao->getOrderList($where);
        if($limit){
            return $query->page(1, $limit)->select()->toArray();
        }

        return $query->select()->toArray();
    }


    public function userMerList($uid, $merId, $page, $limit)
    {
        $query = $this->dao->search([
            'uid' => $uid,
            'mer_id' => $merId,
            'paid' => 2
        ]);
        $count = $query->count();
        $list = $query->with(['presellOrder'])->page($page, $limit)->select();
        foreach ($list as $order) {
            if ($order->activity_type == 2 && $order->status >= 0 && $order->status < 10 && $order->presellOrder) {
                $order->pay_price = bcadd($order->pay_price, $order->presellOrder->pay_price, 2);
            }
        }
        return compact('count', 'list');
    }

    public function express(int $orderId, ?int $merId)
    {
        $order = $this->dao->get($orderId);
        if ($merId && $order['mer_id'] != $merId) throw new ValidateException('订单信息不存在');
        if (!in_array($order['delivery_type'], [1, 4])) throw new ValidateException('订单状态错误');
        return ExpressService::express($order->delivery_id, $order->delivery_name, $order->user_phone);
    }

    public function checkPrinterConfig(int $merId)
    {
        if (!merchantConfig($merId, 'printing_status'))
            throw new ValidateException('打印功能未开启');
        $config = [
            'clientId' => merchantConfig($merId, 'printing_client_id'),
            'apiKey' => merchantConfig($merId, 'printing_api_key'),
            'partner' => merchantConfig($merId, 'develop_id'),
            'terminal' => merchantConfig($merId, 'terminal_number')
        ];
        if (!$config['clientId'] || !$config['apiKey'] || !$config['partner'] || !$config['terminal'])
            throw new ValidateException('打印机配置错误');
        return $config;
    }

    /**
     * TODO 打印机
     * @param int $id
     * @param int $merId
     * @return bool|mixed|string
     * @author Qinii
     * @day 2020-07-30
     */
    public function printer(int $id, int $merId)
    {
        $res = $this->dao->getWhere(['order_id' => $id], '*', ['orderProduct', 'merchant' => function ($query) {
            $query->field('mer_id,mer_name');
        }]);
        foreach ($res['orderProduct'] as $item) {
            $product[] = [
                'store_name' => $item['cart_info']['product']['store_name'] . '【' . $item['cart_info']['productAttr']['sku'] . '】',
                'product_num' => $item['product_num'],
                'price' => bcdiv($item['product_price'], $item['product_num'], 2),
                'product_price' => $item['product_price'],
            ];
        }
        $data = [
            'order_sn' => $res['order_sn'],
            'pay_time' => $res['pay_time'],
            'real_name' => $res['real_name'],
            'user_phone' => $res['user_phone'],
            'user_address' => $res['user_address'],
            'total_price' => $res['total_price'],
            'coupon_price' => $res['coupon_price'],
            'pay_price' => $res['pay_price'],
            'total_postage' => $res['total_postage'],
            'pay_postage' => $res['pay_postage'],
            'mark' => $res['mark'],
        ];
        $config = $this->checkPrinterConfig($merId);
        $printer = new Printer('yi_lian_yun', $config);
        return $res = $printer->setPrinterContent([
            'name' => $res['merchant']['mer_name'],
            'orderInfo' => $data,
            'product' => $product
        ])->startPrinter();
    }

    public function verifyOrder($id, $merId, $serviceId)
    {
        $order = $this->dao->getWhere(['verify_code' => $id, 'mer_id' => $merId]);
        if (!$order)
            throw new ValidateException('订单不存在');
        if ($order->status == 2)
            throw new ValidateException('订单已核销');
        if ($order->status != 0)
            throw new ValidateException('订单状态有误');
        if (!$order->paid)
            throw new ValidateException('订单未支付');
        $order->status = 2;
        $order->verify_time = date('Y-m-d H:i:s');
        $order->verify_service_id = $serviceId;
        Db::transaction(function () use ($order) {
            $this->takeAfter($order, $order->user);
            $order->save();
        });
    }

    public function wxQrcode($orderId, $verify_code)
    {
        $siteUrl = systemConfig('site_url');
        $name = md5('owx' . $orderId . date('Ymd')) . '.jpg';
        $attachmentRepository = app()->make(AttachmentRepository::class);
        $imageInfo = $attachmentRepository->getWhere(['attachment_name' => $name]);

        if (isset($imageInfo['attachment_src']) && strstr($imageInfo['attachment_src'], 'http') !== false && curl_file_exist($imageInfo['attachment_src']) === false) {
            $imageInfo->delete();
            $imageInfo = null;
        }
        if (!$imageInfo) {
//            $codeUrl = set_http_type(rtrim($siteUrl, '/') . '/pages/admin/order_cancellation/index?verify_code=' . $verify_code, request()->isSsl() ? 0 : 1);//二维码链接
            $imageInfo = app()->make(QrcodeService::class)->getQRCodePath($verify_code, $name);
            if (is_string($imageInfo)) throw new ValidateException('二维码生成失败');

            $imageInfo['dir'] = tidy_url($imageInfo['dir'], null, $siteUrl);

            $attachmentRepository->create(systemConfig('upload_type') ?: 1, -2, $orderId, [
                'attachment_category_id' => 0,
                'attachment_name' => $imageInfo['name'],
                'attachment_src' => $imageInfo['dir']
            ]);
            $urlCode = $imageInfo['dir'];
        } else $urlCode = $imageInfo['attachment_src'];
        return $urlCode;
    }

    public function routineQrcode($orderId, $verify_code)
    {
        $name = md5('sort' . $orderId . date('Ymd')) . '.jpg';
        return app()->make(QrcodeService::class)->getRoutineQrcodePath($name, 'pages/admin/order_cancellation/index', 'verify_code=' . $verify_code);
    }

    /**
     * TODO 根据商品ID获取订单数
     * @param int $productId
     * @return int
     * @author Qinii
     * @day 2020-08-05
     */
    public function seckillOrderCounut(int $productId)
    {
        $where = [
            'activity_id' => $productId,
            'product_type' => 1,
            'day' => date('Y-m-d', time())
        ];
        $count = $this->dao->getTattendCount($where, null)->count();
        $count_ = $this->dao->getSeckillRefundCount($where, 2);
        $count__ = $this->dao->getSeckillRefundCount($where, 1);
        return $count - $count_ - $count__;
    }

    /**
     * TODO 根据商品sku获取订单数
     * @param int $productId
     * @return int
     * @author Qinii
     * @day 2020-08-05
     */
    public function seckillSkuOrderCounut(string $sku)
    {
        $where = [
            'product_sku' => $sku,
            'product_type' => 1,
            'day' => date('Y-m-d', time())
        ];
        $count = $this->dao->getTattendCount($where, null)->count();
        $count_ = $this->dao->getSeckillRefundCount($where, 2);
        $count__ = $this->dao->getSeckillRefundCount($where, 1);
        return $count - $count_ - $count__;
    }

    /**
     * TODO 获取sku的总销量
     * @param string $sku
     * @return int|mixed
     * @author Qinii
     * @day 3/4/21
     */
    public function skuSalesCount(string $sku)
    {
        $where = [
            'product_sku' => $sku,
            'product_type' => 1,
        ];
        $count = $this->dao->getTattendSuccessCount($where, null)->count();
        $count_ = $this->dao->getSeckillRefundCount($where, 2);
        $count__ = $this->dao->getSeckillRefundCount($where, 1);
        return $count - $count_ - $count__;
    }

    /**
     * TODO 秒杀获取个人当天限购
     * @param int $uid
     * @param int $productId
     * @return int
     * @author Qinii
     * @day 2020-08-15
     */
    public function getDayPayCount(int $uid, int $productId)
    {
        $make = app()->make(StoreSeckillActiveRepository::class);
        $active = $make->getWhere(['product_id' => $productId]);
        if ($active['once_pay_count'] == 0) return true;

        $where = [
            'activity_id' => $productId,
            'product_type' => 1,
            'day' => date('Y-m-d', time())
        ];

        $count = $this->dao->getTattendCount($where, $uid)->count();
        return ($active['once_pay_count'] > $count);
    }

    /**
     * TODO 秒杀获取个人总限购
     * @param int $uid
     * @param int $productId
     * @return int
     * @author Qinii
     * @day 2020-08-15
     */
    public function getPayCount(int $uid, int $productId)
    {
        $make = app()->make(StoreSeckillActiveRepository::class);
        $active = $make->getWhere(['product_id' => $productId]);
        if ($active['all_pay_count'] == 0) return true;
        $where = [
            'activity_id' => $productId,
            'product_type' => 1,
            'day' => date('Y-m-d', time())
        ];
        $count = $this->dao->getTattendCount($where, $uid)->count();
        return ($active['all_pay_count'] > $count);
    }

    /**
     *  根据订单id查看是否全部退款
     * @Author:Qinii
     * @Date: 2020/9/11
     * @param int $orderId
     * @return bool
     */
    public function checkRefundStatusById(int $orderId, int $refundId)
    {
        return Db::transaction(function () use ($orderId, $refundId) {
            $res = $this->dao->search(['order_id' => $orderId])->with(['orderProduct'])->find();
            $refund = app()->make(StoreRefundOrderRepository::class)->getRefundCount($orderId, $refundId);
            if ($refund) return false;
            foreach ($res['orderProduct'] as $item) {
                if ($item['refund_num'] !== 0) return false;
                $item->is_refund = 3;
                $item->save();
            }
            $res->status = -1;
            $res->save();
            $this->orderRefundAllAfter($res);
            app()->make(StoreOrderStatusRepository::class)->status($orderId, 'refund_all', '订单已全部退款');
            return true;
        });
    }

    public function orderRefundAllAfter($order)
    {
        $couponId = [];
        if ($order->coupon_id) {
            $couponId = explode(',', $order->coupon_id);
        }
        if (count($couponId)) {
            app()->make(StoreCouponUserRepository::class)->updates($couponId, ['status' => 0]);
        }
        app()->make(MerchantRepository::class)->computedLockMoney($order);
    }

    /**
     * @param $id
     * @param $uid
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author xaboy
     * @day 2020/9/17
     */
    public function userDel($id, $uid)
    {
        $order = $this->dao->getWhere([['status', 'in', [0, 3, -1, 11]], ['order_id', '=', $id], ['uid', '=', $uid], ['is_del', '=', 0]]);
        if (!$order || ($order->status == 0 && $order->paid == 1))
            throw new ValidateException('订单状态有误');
        $this->delOrder($order, '订单删除');
    }

    public function delOrder($order, $info = '订单删除')
    {
        Db::transaction(function () use ($info, $order) {
            $order->is_del = 1;
            $order->save();
            app()->make(StoreOrderStatusRepository::class)->status($order->order_id, 'delete', $info);
            $productRepository = app()->make(ProductRepository::class);
            foreach ($order->orderProduct as $cart) {
                $productRepository->orderProductIncStock($order, $cart);
            }
        });
    }

    public function merDelete($id)
    {
        Db::transaction(function () use ($id) {
            $data['is_system_del'] = 1;
            $this->dao->update($id, $data);
            app()->make(StoreOrderReceiptRepository::class)->deleteByOrderId($id);
        });
    }

    public function postageForm($id, $data)
    {
        if (empty($data['OrderPostage'])) {
            $form = Elm::createForm(Route::buildUrl('merchantStoreOrderAddPostage', ['id' => $id])->build());

            $form->setRule([
//                Elm::number('length', '长(cm)', '')->required(),
//                Elm::number('width', '宽(cm)', '')->required(),
//                Elm::number('height', '高(cm)', '')->required(),
//                Elm::number('weight', '重量(kg)', '')->required(),
//                Elm::number('number', '数量(个)', '')->required(),
                Elm::uploadFile('product_url', '产品表(xlsx)', env('APP.DOMAIN') . 'upload/file/0/file?type=1', '')->required(),
                Elm::input('mer_mark', '备注', ''),
                Elm::radio('customs_status', '报关', 1)
                    ->setOptions([
                        ['value' => 1, 'label' => '平台默认报关'],
                    ])->disabled(true)->required(),
            ]);
            return $form->setTitle('添加物流信息');
        } else {
            $form = Elm::createForm(Route::buildUrl('merchantStoreOrderUpdatePostage', ['id' => $id])->build());
            if ($data['OrderPostage']['status'] == 1) {
                $form->setRule([
//                    Elm::number('length', '长(cm)', $data['OrderPostage']['length'])->disabled(true)->required(),
//                    Elm::number('width', '宽(cm)', $data['OrderPostage']['width'])->disabled(true)->required(),
//                    Elm::number('height', '高(cm)', $data['OrderPostage']['height'])->disabled(true)->required(),
//                    Elm::number('weight', '重量(kg)', $data['OrderPostage']['weight'])->disabled(true)->required(),
//                    Elm::number('number', '数量(个)', $data['OrderPostage']['number'])->disabled(true)->required(),
                    Elm::uploadFile('product_url', '产品表(xlsx)', env('APP.DOMAIN') . 'upload/file/0/file?type=1', '')->required(),
                    Elm::input('mer_mark', '备注', $data['OrderPostage']['mark'])->disabled(true),
                    Elm::input('sys_mark', '平台备注', $data['OrderPostage']['sys_mark'])->disabled(true),
                    Elm::input('postage_name', '物流商名称', $data['OrderPostage']['postage_name'])->disabled(true),
                    Elm::input('postage_url', '物流商网址', $data['OrderPostage']['postage_url'])->disabled(true),
                    Elm::input('postage_code', '物流单号', $data['OrderPostage']['postage_code'])->disabled(true),
                    Elm::uploadFile('url', '报价表', '', $data['OrderPostage']['url'])->disabled(true),
                    Elm::input('postage_fee', '运费', $data['OrderPostage']['postage_fee'])->disabled(true),
                    Elm::radio('customs_status', '报关', $data['OrderPostage']['customs_status'])
                        ->setOptions([
                            ['value' => 1, 'label' => '默认报关'],
                        ])->disabled(true)->required(),
                    Elm::radio('status', '状态', $data['OrderPostage']['status'])
                        ->setOptions([
                            ['value' => 1, 'label' => '通过'],
                            ['value' => 2, 'label' => '驳回'],
                            ['value' => 0, 'label' => '待审核'],
                        ])->disabled(true)->required(),
                ]);
            } else {
                $form->setRule([
//                    Elm::number('length', '长(cm)', $data['OrderPostage']['length'])->required(),
//                    Elm::number('width', '宽(cm)', $data['OrderPostage']['width'])->required(),
//                    Elm::number('height', '高(cm)', $data['OrderPostage']['height'])->required(),
//                    Elm::number('weight', '重量(kg)', $data['OrderPostage']['weight'])->required(),
//                    Elm::number('number', '数量(个)', $data['OrderPostage']['number'])->required(),
                    Elm::uploadFile('product_url', '产品表(xlsx)', env('APP.DOMAIN') . 'upload/file/0/file?type=1', $data['OrderPostage']['product_url'])->required(),
                    Elm::input('mer_mark', '备注', $data['OrderPostage']['mark']),
                    Elm::input('sys_mark', '平台备注', $data['OrderPostage']['sys_mark'])->disabled(true),
                    Elm::radio('customs_status', '报关', $data['OrderPostage']['customs_status'])
                        ->setOptions([
                            ['value' => 1, 'label' => '平台默认报关'],
                        ])->disabled(true)->required(),
                    Elm::radio('status', '状态', $data['OrderPostage']['status'])
                        ->setOptions([
                            ['value' => 1, 'label' => '通过'],
                            ['value' => 2, 'label' => '驳回'],
                            ['value' => 0, 'label' => '待审核'],
                        ])->disabled(true)->required(),
                ]);
            }
            return $form->setTitle('修改物流信息');
        }
    }

    public function clearanceForm($id, $data, $token)
    {
        $form = Elm::createForm(Route::buildUrl('systemOrderAddClearance', ['id' => $id])->build());
        if (!empty($data['OrderClearance']) && $data['OrderClearance']['status'] == 1) {
            //查看
            $form->setRule([
                Elm::number('price', '清关价格', $data['OrderClearance']['price'])->disabled(true)->required(),
                Elm::uploadImage('url', '清关凭证', env('APP.DOMAIN') . 'upload/image/0/file?type=1', $data['OrderClearance']['url'])
                    ->disabled(true)
                    ->headers(['x-token' => $token])
                    ->required(),
                Elm::radio('status', '清关信息确认', $data['OrderClearance']['status'])
                    ->setOptions([
                        ['value' => 0, 'label' => '未确认'],
                        ['value' => 1, 'label' => '已确认'],
                    ])->disabled(true)
                    ->required(),
            ]);
        } elseif (!empty($data['OrderClearance']) && $data['OrderClearance']['status'] == 0) {
            //修改
            $form->setRule([
                Elm::number('price', '清关价格', $data['OrderClearance']['price'], $data['OrderClearance']['price'])->required(),
                Elm::uploadImage('url', '清关凭证', env('APP.DOMAIN') . 'upload/image/0/file?type=1', $data['OrderClearance']['url'])
                    ->headers(['x-token' => $token])
                    ->required(),
                Elm::radio('status', '清关信息确认', $data['OrderClearance']['status'])
                    ->setOptions([
                        ['value' => 0, 'label' => '未确认'],
                        ['value' => 1, 'label' => '已确认'],
                    ])->required(),
            ]);
        } else {
            //添加
            $form->setRule([
                Elm::number('price', '清关价格')->required(),
                Elm::uploadImage('url', '清关图片', env('APP.DOMAIN') . 'upload/image/0/file?type=1')
                    ->headers(['x-token' => $token])
                    ->required(),
                Elm::radio('status', '清关信息确认', 1)
                    ->setOptions([
                        ['value' => 0, 'label' => '未确认'],
                        ['value' => 1, 'label' => '已确认'],
                    ])->required(),
            ]);
        }

        return $form->setTitle('清关信息');
    }

    public function updatePostageForm($id, $data, $token)
    {
        $form = Elm::createForm(Route::buildUrl('systemStoreOrderUpdatePostage', ['id' => $id])->build());
        $express = app()->make(ExpressRepository::class);
        if (!empty($data['OrderPostage']) && $data['OrderPostage']['status'] == 1) { // && $data['OrderPostage']['status'] == 1
            $form->setRule([
//                Elm::number('length', '长(cm)', $data['OrderPostage']['length'])->disabled(true)->required(),
//                Elm::number('width', '宽(cm)', $data['OrderPostage']['width'])->disabled(true)->required(),
//                Elm::number('height', '高(cm)', $data['OrderPostage']['height'])->disabled(true)->required(),
//                Elm::number('weight', '重量(kg)', $data['OrderPostage']['weight'])->disabled(true)->required(),
//                Elm::number('number', '数量(个)', $data['OrderPostage']['number'])->disabled(true)->required(),
                Elm::uploadFile('product_url', '产品表(xlsx)', env('APP.DOMAIN') . 'upload/file/0/file?type=1', $data['OrderPostage']['product_url'])->headers(['x-token' => $token])->disabled(true),
                Elm::input('mer_mark', '商户备注', $data['OrderPostage']['mer_mark'])->disabled(true),
                Elm::input('sys_mark', '平台备注', $data['OrderPostage']['sys_mark'])->disabled(true),
                Elm::input('postage_name', '物流商名称', $data['OrderPostage']['postage_name']),
                Elm::input('postage_url', '物流商网址', $data['OrderPostage']['postage_url']),
                Elm::input('postage_code', '物流单号', $data['OrderPostage']['postage_code']),

                Elm::uploadFile('url', '报价表(xlsx)', env('APP.DOMAIN') . 'upload/file/0/file?type=1', $data['OrderPostage']['url'])->headers(['x-token' => $token]),
                Elm::url('file_url', '文件路径',$data['OrderPostage']['url']),
                Elm::input('postage_fee', '运费', $data['OrderPostage']['postage_fee'])->disabled(true)->required(),
                Elm::radio('status', '状态', 1)
                    ->setOptions([
                        ['value' => 1, 'label' => '通过'],
                        ['value' => 2, 'label' => '驳回'],
                    ])->disabled(true)->required(),
            ]);
        } else {
            $form->setRule([
//                Elm::number('length', '长(cm)', $data['OrderPostage']['length'])->required(),
//                Elm::number('width', '宽(cm)', $data['OrderPostage']['width'])->required(),
//                Elm::number('height', '高(cm)', $data['OrderPostage']['height'])->required(),
//                Elm::number('weight', '重量(kg)', $data['OrderPostage']['weight'])->required(),
//                Elm::number('number', '数量(个)', $data['OrderPostage']['number'])->required(),

                //Elm::uploadFile('product_url', '产品表', env('APP.DOMAIN') . 'upload/file/0/file', ''),
                Elm::radio('model', '发货信息', 1)
                    ->setOptions([
                        ['value' => 1, 'label' => '自动生成'],
                        ['value' => 2, 'label' => '手动输入'],
                    ])->required(),
                Elm::select('express_id', '快递公司')->options(function () use ($express) {
                    return $express->allOptions();
                })->requiredNum()->col(12),
                Elm::input('postage_name', '物流商名称', ''),
                Elm::input('postage_url', '物流商网址', ''),
                Elm::input('postage_code', '物流单号', ''),
//                Elm::uploadFile('url', '报价表', env('APP.DOMAIN') . 'upload/file/0/file', '')
//                    ->headers(['x-token' => $token]),
                Elm::input('mer_mark', '商户备注', ''),
                Elm::input('sys_mark', '平台备注', ''),
                //Elm::input('postage_fee', '运费', 0),
                Elm::radio('status', '状态', 1)
                    ->setOptions([
                        ['value' => 1, 'label' => '通过'],
                        ['value' => 2, 'label' => '驳回'],
                    ])->required(),
            ]);
        }

        return $form->setTitle('物流信息');
    }

    public function updPostageForm($id, $data, $token)
    {
        $form = Elm::createForm(Route::buildUrl('merchantStoreOrderUpdPostage', ['id' => $id])->build());
        $express = app()->make(ExpressRepository::class);
        if (!empty($data['OrderPostage']) && $data['OrderPostage']['status'] == 1) { // && $data['OrderPostage']['status'] == 1
            $form->setRule([
//                Elm::number('length', '长(cm)', $data['OrderPostage']['length'])->disabled(true)->required(),
//                Elm::number('width', '宽(cm)', $data['OrderPostage']['width'])->disabled(true)->required(),
//                Elm::number('height', '高(cm)', $data['OrderPostage']['height'])->disabled(true)->required(),
//                Elm::number('weight', '重量(kg)', $data['OrderPostage']['weight'])->disabled(true)->required(),
//                Elm::number('number', '数量(个)', $data['OrderPostage']['number'])->disabled(true)->required(),
                Elm::uploadFile('product_url', '产品表(xlsx)', env('APP.DOMAIN') . 'upload/file/0/file?type=1', $data['OrderPostage']['product_url'])->headers(['x-token' => $token])->disabled(true),
                Elm::input('mer_mark', lang('merchant_note'), $data['OrderPostage']['mer_mark'])->disabled(true),
                Elm::input('sys_mark', lang('platform_note'), $data['OrderPostage']['sys_mark'])->disabled(true),
                Elm::input('postage_name', lang('logistics_company_name'), $data['OrderPostage']['postage_name']),
                Elm::input('postage_url', lang('logistics_company_url'), $data['OrderPostage']['postage_url']),
                Elm::input('postage_code', lang('logistics_no'), $data['OrderPostage']['postage_code']),

                Elm::uploadFile('url', '报价表(xlsx)', env('APP.DOMAIN') . 'upload/file/0/file?type=1', $data['OrderPostage']['url'])->headers(['x-token' => $token]),
                Elm::url('file_url', '文件路径',$data['OrderPostage']['url']),
                //Elm::input('postage_fee', '运费', $data['OrderPostage']['postage_fee'])->disabled(true)->required(),
                Elm::radio('status', lang('Status'), 1)
                    ->setOptions([
                        ['value' => 1, 'label' => lang('pass')],
                        ['value' => 2, 'label' => lang('reject')],
                    ])->disabled(true)->required(),
            ]);
        } else {
            $form->setRule([
//                Elm::number('length', '长(cm)', $data['OrderPostage']['length'])->required(),
//                Elm::number('width', '宽(cm)', $data['OrderPostage']['width'])->required(),
//                Elm::number('height', '高(cm)', $data['OrderPostage']['height'])->required(),
//                Elm::number('weight', '重量(kg)', $data['OrderPostage']['weight'])->required(),
//                Elm::number('number', '数量(个)', $data['OrderPostage']['number'])->required(),

                //Elm::uploadFile('product_url', '产品表', env('APP.DOMAIN') . 'upload/file/0/file', ''),
                Elm::radio('model', lang('delivery_info'), 1)
                    ->setOptions([
                        ['value' => 1, 'label' => lang('autogeneration')],
                        ['value' => 2, 'label' => lang('manual_input')],
                    ])->required(),
                Elm::select('express_id', lang('courier_company'))->options(function () use ($express) {
                    return $express->allOptions();
                })->requiredNum()->col(12),
                Elm::input('postage_name', lang('logistics_company_name'), ''),
                Elm::input('postage_url', lang('logistics_company_url'), ''),
                Elm::input('postage_code', lang('logistics_no'), ''),
//                Elm::uploadFile('url', '报价表', env('APP.DOMAIN') . 'upload/file/0/file', '')
//                    ->headers(['x-token' => $token]),
                Elm::input('mer_mark', lang('merchant_note'), ''),
                Elm::input('sys_mark', lang('platform_note'), ''),
                //Elm::input('postage_fee', '运费', 0),
                Elm::radio('status', lang('Status'), 1)
                    ->setOptions([
                        ['value' => 1, 'label' => lang('pass')],
                        ['value' => 2, 'label' => lang('reject')],
                    ])->required(),
            ]);
        }

        return $form->setTitle(lang('logistics_info'));
    }


    public function merUpdPostageForm($id, $data, $token)
    {
        $form = Elm::createForm(Route::buildUrl('merchantStoreMerOrderUpdPostage', ['id' => $id])->build());
        $express = app()->make(ExpressRepository::class);
        $form->setRule([
            Elm::select('express_id', lang('courier_company'))->options(function () use ($express) {
                return $express->allOptions();
            })->requiredNum()->col(12),
            Elm::input('postage_name', lang('logistics_company_name'), ''),
            Elm::input('postage_url', lang('logistics_company_url'), ''),
            Elm::input('postage_code', lang('logistics_no'), ''),
            Elm::input('mer_mark', lang('merchant_note'), ''),
        ]);

        return $form->setTitle(lang('logistics_info'));
    }
    /**
     * @param $id
     * @return \FormBuilder\Form
     * @author Qinii
     */
    public function sendProductForm($id, $data)
    {
        $express = app()->make(ExpressRepository::class)->options();
        $form = Elm::createForm(Route::buildUrl('merchantStoreOrderDelivery', ['id' => $id])->build());

        if (in_array($data['delivery_type'], [1, 2])) {
            if ($data['delivery_type'] == 1) {
                $form->setRule([
                    Elm::hidden('delivery_type', 1),
                    [
                        'type' => 'span',
                        'title' => '原快递名称',
                        'children' => [(string)$data['delivery_name']]
                    ],
                    [
                        'type' => 'span',
                        'title' => '原快递单号',
                        'children' => [(string)$data['delivery_id']]
                    ],
                    Elm::select('delivery_name', '快递名称')->options(function () use ($express) {
                        return $express;
                    }),
                    Elm::input('delivery_id', '快递单号')->required(),
                ]);
            } else {
                $form->setRule([
                    Elm::hidden('delivery_type', 2),
                    [
                        'type' => 'span',
                        'title' => '原送货人姓名',
                        'children' => [(string)$data['delivery_name']]
                    ],
                    [
                        'type' => 'span',
                        'title' => '原手机号',
                        'children' => [(string)$data['delivery_id']]
                    ],
                    Elm::input('delivery_name', '送货人姓名')->required(),
                    Elm::input('delivery_id', '手机号')->required(),
                ]);
            }
        }
        if ($data['delivery_type'] == 3) {
            $form->setRule([
                Elm::hidden('delivery_type', 3),
                [
                    'type' => 'span',
                    'title' => '发货类型',
                    'children' => ['无需物流']
                ]
            ]);
        }
        if (!$data['delivery_type']) {
            $form->setRule([
                Elm::radio('delivery_type', '发货类型', 1)
                    ->setOptions([
                        ['value' => 1, 'label' => '发货'],
                        ['value' => 2, 'label' => '送货'],
                        ['value' => 3, 'label' => '无需物流'],
                    ])->control([
                        [
                            'value' => 1,
                            'rule' => [
                                Elm::select('delivery_name', '快递名称')->options(function () use ($express) {
                                    return $express;
                                }),
                                Elm::input('delivery_id', '快递单号')->required(),
                            ]
                        ],
                        [
                            'value' => 2,
                            'rule' => [
                                Elm::input('delivery_name', '送货人姓名')->required(),
                                Elm::input('delivery_id', '手机号')->required(),
                            ]
                        ],
                        [
                            'value' => 3,
                            'rule' => []
                        ],

                    ]),
            ]);
        }

        return $form->setTitle('发货信息');
    }

    /**
     * TODO 导入发货信息
     * @param array $data
     * @param $merId
     * @author Qinii
     * @day 3/16/21
     */
    public function setWhereDeliveryStatus(array $arrary, $merId)
    {
        //读取excel
        $data = SpreadsheetExcelService::instance()->_import($arrary['path'], $arrary['sql'], $arrary['where'], 4);
        if (!$data) return;
        $import_id = $arrary['import_id'];
        Db::transaction(function () use ($data, $merId, $import_id) {
            $result = [];
            $num = 0;
            $count = 0;
            $status = 0;
            foreach ($data as $datum) {
                $value = [];
                $ret = [];
                if ($datum['where']) {
                    $count = $count + 1;
                    if (empty($datum['value']['delivery_id'])) {
                        $mark = '发货单号为空';
                    } else {
                        $ret = $this->getSearch([])
                            ->where('status', 0)
                            ->where('paid', 2)
                            ->where('order_type', 0)
                            ->where('mer_id', $merId)
                            ->where($datum['where'])
                            ->find();
                        $mark = '数据有误或已发货';
                    }
                    if ($ret) {
                        try {
                            $value = array_merge($datum['value'], ['status' => 1]);
                            $value['delivery_type'] = 1;
                            $this->delivery($ret['order_id'], $value);

                            $status = 1;
                            $mark = '';

                            $num = $num + 1;
                        } catch (\Exception $exception) {
                            $mark = '数据库操作失败';
                        }
                    }
                    $datum['where']['mark'] = $mark;
                    $datum['where']['mer_id'] = $merId;
                    $datum['where']['status'] = $status;
                    $datum['where']['import_id'] = $import_id;
                    $result[] = array_merge($datum['where'], $datum['value']);
                }
            }
            // 记录入库操作
            if (!empty($result)) app()->make(StoreImportDeliveryRepository::class)->insertAll($result);
            $_status = ($count == $num) ? 1 : (($num < 1) ? -1 : 10);
            app()->make(StoreImportRepository::class)->update($import_id, ['count' => $count, 'success' => $num, 'status' => $_status]);
        });
        if (file_exists($arrary['path'])) unlink($arrary['path']);
    }

    /**
     * @param int|null $id
     * @param array $formData
     * @return Form
     * @throws FormBuilderException
     * @author xaboy
     * @day 2020-04-20
     */
    public function offlineForm($id, array $formData = [])
    {
        $form = Elm::createForm(Route::buildUrl('orderOfflineCheckUpdate', ['id' => $id])->build());

        $form->setRule([
            Elm::uploadImage('img','支付凭证','',$formData['img']),
            Elm::radio('type','类型', $formData['type'])->setOptions([
                ['value' => 1, 'label' => '定金'],
                ['value' => 2, 'label' => '尾款物流'],
                ['value' => 3, 'label' => '清关'],
            ])->disabled(true),
            Elm::radio('is_check', '审核', $formData['is_check'])->setOptions([
                ['value' => 1, 'label' => '通过'],
                ['value' => 2, 'label' => '不通过'],
            ]),
            Elm::input('cause','不通过原因','','')
        ]);

        return $form->setTitle('审核线下转款');
    }

    /**
     * 订单拆分
     * @param int $id
     * @param array $data
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author Blue
     * @day  2022/11/26
     */
    public function split(int $id, array $data)
    {
        $order = $this->dao->get($id);
        if ($order->isEmpty()) {
            throw new ValidateException('订单信息错误');
        }
        $copyOrder = $order->toArray();
        $product = app()->make(StoreOrderProductRepository::class);
        unset($copyOrder['order_id']);
        $split_num = 0;
        foreach ($data as $k=>$v){
            $split_num += (int)$v['num'];
        }
        if(($copyOrder['total_num'] - $split_num) <= 0){
            $this->dao->update($id, ['status'=>7]);
            app()->make(StoreOrderStatusRepository::class)->status($id, 'change', '订单生产完成');
            return true;
        }
        Db::transaction(function () use ($id, $data, $copyOrder, $order, $product) {
            $total_num = 0;
            $total_price = 0;
            $order_products = [];
            foreach ($data as $k=>$v){
                if($v['num'] == 0) continue;
                $orderProduct = $product->dao->getWhere(['order_product_id' => $v['product_id']]);
                $price = round($orderProduct->product_price / $orderProduct->product_num ,2); //单个商品金额
                $product_price = round($price * $v['num'] ,2);  // 商品总金额
                $product_num = $v['num'];  //商品数量
                $total_num = $total_num + $v['num'];  //订单商品总数
                $total_price = $total_price + $product_price;  // 订单商品总金额
                $upd = [
                    'product_price' => $orderProduct->product_price - $product_price,
                    'product_num' => $orderProduct->product_num - $product_num
                ];
                $product->dao->update($v['product_id'],$upd);
                //订单产品信息
                $order_products[] = [
                    'cart_id' => $orderProduct->cart_id,
                    'uid' => $orderProduct->uid,
                    'product_id' => $orderProduct->product_id,
                    'activity_id' => $orderProduct->activity_id,
                    'product_price' => $product_price,
                    'extension_one' => $orderProduct->extension_one,
                    'extension_two' => $orderProduct->extension_two,
                    'product_sku' => $orderProduct->product_sku,
                    'product_num' => $product_num,
                    'refund_num' => $product_num,
                    'integral' => $orderProduct->integral,
                    'product_type' => $orderProduct->product_type,
                    'cart_info' => json_encode($orderProduct->cart_info),
                    'is_refund' => $orderProduct->is_refund,
                    'is_reply' => $orderProduct->is_reply
                ];
            }

            $copyOrder['total_num'] = $total_num;
            $copyOrder['total_price'] = $total_price;
            $copyOrder['deposit_price'] = round($total_price * $order->deposit_point ,2);
            $copyOrder['final_price'] = $total_price - $copyOrder['deposit_price'];
            $copyOrder['pay_price'] = $total_price;
            $copyOrder['clearance_price'] = 0;
            $copyOrder['total_postage'] = 0;
            $copyOrder['status'] = 7;
            $copyOrder['p_order_sn'] = $order['order_sn'];
            $copyOrder['is_split'] = 0;
            $copyOrder['split'] = 0;
            $order = $order->toArray();

            $order['total_num'] = $order['total_num'] - $copyOrder['total_num'];
            $order['total_price'] = $order['total_price'] - $copyOrder['total_price'];
            $order['deposit_price'] = $order['deposit_price'] - $copyOrder['deposit_price'];
            $order['final_price'] = $order['final_price'] - $copyOrder['final_price'];
            $order['pay_price'] = $order['pay_price'] - $copyOrder['pay_price'];
            $order['p_order_sn'] = $order['order_sn'];
            $order['split'] = 1;
            $this->dao->update($id,$order);

            $num = substr($order['order_sn'],-1);
            //$copyOrder['order_sn'] = $this->getNewOrderId(1) . ((int)$num+1);
            $copyOrder['order_sn'] = $order['order_sn'] . ((int)$num+1);
            $inorder = $this->dao->create($copyOrder);
            foreach ($order_products as $k=>$v){
                $order_products[$k]['order_id'] = $inorder->order_id;
            }
            $product->dao->insertAll($order_products);

        });
    }

    public function findOder($gid){
        return $this->dao->where(['group_order_id'=>$gid])->order('id DESC')->find();
    }

    public function findOderSn($order_sn){
        return $this->dao->getWhere(['order_sn'=>$order_sn]);
    }

    public function storeFindOderSn($mer_id,$order_sn){
        return $this->dao->getWhere(['order_sn'=>$order_sn,'mer_id'=>$mer_id]);
    }


    public function uidGetOrderNumber($uid){
        $query = $this->dao->search([
            'uid' => $uid,
            'paid' => 2
        ]);
        return $query->count();
        return $this->dao
            ->search(['uid' => $uid,'paid' => 2])
            ->count();
    }

    public function findOrderList($keyword, $page = 0, $limit = 20)
    {
        $query = $this->dao->search([
            'keyword' => $keyword
        ]);
        $count = $query->count();
        $list = $query->page($page, $limit)->select();
        return compact('count', 'list');
    }

    public function getCarIds($orderIds){
        return $this->dao->getCarIds($orderIds);
    }

    public function getCartIds($group_order_id){
        return $this->dao->getCartIds($group_order_id);
    }

    public function merchantFQ(array $where, $page, $limit)
    {
        $status = $where['status'];
        unset($where['status']);
        $query = $this->dao->search($where)
            ->where($this->getOrderType($status))
            ->with([
                'orderProduct',
                'OrderPostage',
                'merchant' => function ($query) {
                    $query->field('mer_id,mer_name');
                },
                'verifyService' => function ($query) {
                    $query->field('service_id,nickname');
                },
                'finalOrder',
                'groupUser.groupBuying',
                'TopSpread' => function ($query) {
                    $query->field('uid,nickname,avatar');
                },
                'spread' => function ($query) {
                    $query->field('uid,nickname,avatar');
                },
            ]);
        $count = $query->count();
        $list = $query->page($page, $limit)
            ->select()
            ->append(['refund_extension_one', 'refund_extension_two'])
            ->each(function ($item) {

                if ($item->pay_type == 9) {
                    $item->storeOrderOfflie1 = StoreOrderOffline::where('order_id', $item->order_id)
                        ->with('bank')
                        ->where('type', 1)
                        ->find();
                }

                if ($item->final_pay_type == 9) {
                    $item->storeOrderOfflie2 = StoreOrderOffline::where('order_id', $item->order_id)
                        ->with('bank')
                        ->where('type', 2)
                        ->find();
                }

                if ($item->clearance_pay_type == 9) {
                    $item->storeOrderOfflie3 = StoreOrderOffline::where('order_id', $item->order_id)
                        ->with('bank')
                        ->where('type', 3)
                        ->find();
                }
                $item->url = StoreOrderQualityInfo::where('order_id', $item->order_id)->column('url');
                $type = StoreOrderRepository::PAY_TYPE_A;
                $item->pay_type_name = $type[$item->pay_type];
            })->toArray();
        $attrValue = app()->make(ProductAttrValueRepository::class);
        foreach ($list as $k=>$v){
            if(!$v['orderProduct']) continue;
            foreach ($v['orderProduct'] as $i=>$j){
                $attr = $attrValue->getSearch(['unique'=>$j['product_sku']])->find();
                if($attr){
                    $list[$k]['orderProduct'][$i]['bar_code'] = $attr['bar_code'];
                    $list[$k]['orderProduct'][$i]['cart_info']['productAttr']['sku'] = $attr['sku_spanish'];
                }else{
                    $list[$k]['orderProduct'][$i]['bar_code'] = '';
                }
            }
        }
        return compact('count', 'list');
    }

    public function fqOrderList()
    {
        $query = $this->dao->getOrderList();
        if($limit){
            return $query->page(1, $limit)->select()->toArray();
        }
        return $query->select()->toArray();
    }

    public function paidOrderList()
    {
        return $this->dao
            ->search(['status' => 1, 'paid' => 2])
            ->where('StoreOrder.is_del', 0)
            ->where('StoreOrder.pay_time', '<', date('Y-m-d H:i:s', strtotime('-30 days')))
            ->select();
    }

    public function fqTitleNumber(?int $merId, ?int $orderType)
    {
        $where = [];
        $sysDel = $merId ? 0 : null;
        if ($merId) $where['mer_id'] = $merId;
        if ($orderType === 0) $where['order_type'] = 0;
        if ($orderType === 1) $where['take_order'] = 1;
        $all = $this->dao
            ->search($where, $sysDel)
            ->where($this->getOrderType(0))
            ->count();

        $statusAll = $all;
        $unpaid = $this->dao->search($where, $sysDel)->where($this->getOrderType(1))->count();
        $unshipped = $this->dao->search($where, $sysDel)->where($this->getOrderType(2))->count();
        $untake = $this->dao->search($where, $sysDel)->where($this->getOrderType(3))->count();
        $unevaluate = $this->dao->search($where, $sysDel)->where($this->getOrderType(4))->count();
        $complete = $this->dao->search($where, $sysDel)->where($this->getOrderType(5))->count();
        $refund = $this->dao->search($where, $sysDel)->where($this->getOrderType(6))->count();
        $del = $this->dao->search($where, $sysDel)->where($this->getOrderType(7))->count();

        $factory = $this->dao->search($where, $sysDel)->where($this->getOrderType(9))->count();
        $quality = $this->dao->search($where, $sysDel)->where($this->getOrderType(10))->count();
        $deliver = $this->dao->search($where, $sysDel)->where($this->getOrderType(11))->count();
        $final = $this->dao->search($where, $sysDel)->where($this->getOrderType(12))->count();
        $clearance = $this->dao->search($where, $sysDel)->where($this->getOrderType(13))->count();
        $refunding = $this->dao->search($where, $sysDel)->where($this->getOrderType(14))->count();
        $refundend = $this->dao->search($where, $sysDel)->where($this->getOrderType(-1))->count();

        return compact('all', 'statusAll', 'unpaid',
            'unshipped', 'untake', 'unevaluate',
            'complete', 'refund', 'del', 'factory',
            'quality', 'final', 'deliver', 'clearance','refunding','refundend');
    }

    public function v1Balance(User $user, StoreGroupOrder $groupOrder)
    {
        $lang = get_multi_lang();

        if (!systemConfig('yue_pay_status')){
            if ($lang == 'chinese'){
                throw new ValidateException('未开启余额支付');
            }elseif ($lang == 'english'){
                throw new ValidateException('Balance payment not opened');
            }else{
                throw new ValidateException('Pago del saldo no abierto');
            }
        }

        $price = 0;
        //定金支付
        //本地购买支付全款
        if($groupOrder['order_class'] == 1) $groupOrder['deposit_price'] = $groupOrder['total_price'];
        if ($groupOrder['step'] == 1 && $user['now_money'] < $groupOrder['deposit_price']){
            if ($lang == 'chinese'){
                throw new ValidateException('对不起,您的余额不足' .
                    floatval($groupOrder['deposit_price']));
            }elseif ($lang == 'english'){
                throw new ValidateException('Sorry, your balance is insufficient' .
                    floatval($groupOrder['deposit_price']));
            }else{
                throw new ValidateException('Lo siento, su saldo es insuficiente.' .
                    floatval($groupOrder['deposit_price']));
            }

        }

        //尾款物流支付
        if ($groupOrder['step'] == 3 && $user['now_money'] < ($groupOrder['final_price'] + $groupOrder['total_postage'])){
            if ($lang == 'chinese'){
                throw new ValidateException('对不起,您的余额不足' .
                    floatval($groupOrder['final_price'] + $groupOrder['total_postage']));
            }elseif ($lang == 'english'){
                throw new ValidateException('Sorry, your balance is insufficient' .
                    floatval($groupOrder['final_price'] + $groupOrder['total_postage']));
            }else{
                throw new ValidateException('Lo siento, su saldo es insuficiente.' .
                    floatval($groupOrder['final_price'] + $groupOrder['total_postage']));
            }
        }

        //清关支付
        if ($groupOrder['step'] == 5 && $user['now_money'] < $groupOrder['clearance_price']){
            if ($lang == 'chinese'){
                throw new ValidateException('对不起,您的余额不足' .
                    floatval($groupOrder['clearance_price']));
            }elseif ($lang == 'english'){
                throw new ValidateException('Sorry, your balance is insufficient' .
                    floatval($groupOrder['clearance_price']));
            }else{
                throw new ValidateException('Lo siento, su saldo es insuficiente.' .
                    floatval($groupOrder['clearance_price']));
            }
        }
        $title = [];
        if($groupOrder->order_class == 2) {
            if ($groupOrder->step == 1) {
                //定金
                $price = $groupOrder->deposit_price;
                $title['title'] = '(定金)';
                $title['title_english'] = '(earnest)';
                $title['title_spanish'] = '(depósito)';
            } elseif ($groupOrder->step == 3) {
                //物流和尾款
                $price = $groupOrder->final_price;
                $title['title'] = '(物流和尾款)';
                $title['title_english'] = '(Logistics and balance)';
                $title['title_spanish'] = '(Logística y equilibrio)';
            } elseif ($groupOrder->step == 5) {
                //清关费
                $price = $groupOrder->clearance_price;
                $title['title'] = '(清关费)';
                $title['title_english'] = '(customs clearance fee)';
                $title['title_spanish'] = '(Tasas de despacho de aduana)';
            }
        }else{
            $price = $groupOrder->deposit_price;
            $title['title'] = '';
            $title['title_english'] = '';
            $title['title_spanish'] = '';
        }
        Db::transaction(function () use ($user, $groupOrder,$price,$title) {
            $user->now_money = bcsub($user->now_money, $price, 2);
            $user->save();
            $userBillRepository = app()->make(UserBillRepository::class);
            $userBillRepository->decBill($user['uid'], 'now_money', 'pay_product', [
                'link_id' => $groupOrder['group_order_id'],
                'status' => 1,
                'title' => '购买商品'.$title['title'],
                'number' => $price,
                'mark' => '余额支付支付' . floatval($price) . '元购买商品',
                'balance' => $user->now_money,
                'title_english' => 'Purchase goods'.$title['title_english'],
                'title_spanish' => 'Comprar bienes'.$title['title_spanish'],
                'mark_english' => 'Balance payments are paid ￥ ' . floatval($price) . ' Purchase goods',
                'mark_spanish' => 'Los pagos de saldo se pagan ￥ ' . floatval($price) . ' Comprar bienes'
            ]);
            $this->paySuccess($groupOrder);
        });

        if ($lang == 'chinese'){
            $str = "余额支付成功";
        }elseif($lang == 'english'){
            $str = 'Balance payment succeeded';
        }else{
            $str = 'Saldo pagado con éxito';
        }
        return app('json')->status('success', $str, ['order_id' => $groupOrder['group_order_id']]);
    }
}
