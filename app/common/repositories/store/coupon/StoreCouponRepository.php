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


namespace app\common\repositories\store\coupon;


use app\common\dao\store\coupon\StoreCouponDao;
use app\common\dao\store\coupon\StoreCouponProductDao;
use app\common\model\store\coupon\StoreCoupon;
use app\common\repositories\BaseRepository;
use app\common\repositories\store\product\ProductRepository;
use FormBuilder\Exception\FormBuilderException;
use FormBuilder\Factory\Elm;
use FormBuilder\Form;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\Route;

/**
 * Class StoreCouponIssueRepository
 * @package app\common\repositories\store\coupon
 * @author xaboy
 * @day 2020-05-13
 * @mixin StoreCouponDao
 */
class StoreCouponRepository extends BaseRepository
{
    /**
     * @var StoreCouponDao
     */
    protected $dao;

    /**
     * StoreCouponIssueRepository constructor.
     * @param StoreCouponDao $dao
     */
    public function __construct(StoreCouponDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * @param int $merId
     * @param array $where
     * @param $page
     * @param $limit
     * @return array
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author xaboy
     * @day 2020-05-14
     */
    public function getList(?int $merId, array $where, $page, $limit)
    {
        $baseQuery = $this->dao->search($merId, $where)->with(['merchant' => function ($query) {
            $query->field('mer_id,mer_name,is_trader');
        }]);
        $count = $baseQuery->count($this->dao->getPk());
        $list = $baseQuery->page($page, $limit)->select();
        foreach ($list as $item) {
            $item->append(['used_num', 'send_num']);
        }
        return compact('count', 'list');
    }

    /**
     * @param array $data
     * @author xaboy
     * @day 2020/5/26
     */
    public function create(array $data)
    {
        if (isset($data['total_count'])) $data['remain_count'] = $data['total_count'];
        Db::transaction(function () use ($data) {
            $products = array_column((array)$data['product_id'], 'id');
            unset($data['product_id']);
            if ($data['type'] == 1 && !count($products))
                throw new ValidateException('请选择产品');
            $coupon = $this->dao->create($data);
            if (!count($products)) return $coupon;
            $lst = [];
            foreach ($products as $product) {
                $lst[] = [
                    'product_id' => (int)$product,
                    'coupon_id' => $coupon->coupon_id
                ];
            }
            app()->make(StoreCouponProductDao::class)->insertAll($lst);
        });
    }

    /**
     * @param $id
     * @return Form
     * @throws DataNotFoundException
     * @throws DbException
     * @throws FormBuilderException
     * @throws ModelNotFoundException
     * @author xaboy
     * @day 2020/5/26
     */
    public function cloneCouponForm($id)
    {
        $couponInfo = $this->dao->getWith($id, ['product'])->toArray();
        if ($couponInfo['is_timeout']) {
            $couponInfo['range_date'] = [$couponInfo['start_time'], $couponInfo['end_time']];
        }
        if ($couponInfo['coupon_type']) {
            $couponInfo['use_start_time'] = [$couponInfo['use_start_time'], $couponInfo['use_end_time']];
        }
        $couponInfo['product_id'] = [];
        if (count($couponInfo['product'])) {
            $productIds = array_column($couponInfo['product'], 'product_id');
            /** @var ProductRepository $make */
            $make = app()->make(ProductRepository::class);
            $products = $make->productIdByImage($couponInfo['mer_id'], $productIds);
            foreach ($products as $product) {
                $couponInfo['product_id'][] = ['id' => $product['product_id'], 'src' => $product['image']];
            }
        }
        $couponInfo['use_type'] = $couponInfo['use_min_price'] > 0 ? 1 : 0;
        return $this->form()->formData($couponInfo)->setTitle('复制优惠券');
    }


    /**
     * @return Form
     * @throws FormBuilderException
     * @author xaboy
     * @day 2020/5/20
     */
    public function form()
    {
        return Elm::createForm(Route::buildUrl('merchantCouponCreate')->build(), [
            Elm::input('title', lang('Coupon_Name'))->required(),
            Elm::input('title_english', lang('Coupon_Name').lang('_en')),
            Elm::input('title_spanish', lang('Coupon_Name').lang('_sp')),
            Elm::radio('type', lang('Coupon_Type'), 0)
                ->setOptions([
                    ['value' => 0, 'label' => lang('Store_Voucher')],
                    ['value' => 1, 'label' => lang('Product_Voucher')],
                ])->control([
                    [
                        'value' => 1,
                        'rule' => [
                            Elm::frameImages('product_id', lang('commodity'), '/' . config('admin.merchant_prefix') . '/setting/storeProduct?field=product_id')
                                ->width('680px')->height('480px')->modal(['modal' => false])->prop('srcKey', 'src')->required(),
                        ]
                    ],
                ]),
            Elm::number('coupon_price', lang('Coupon_face_value'))->min(0)->precision(1)->required(),
            Elm::radio('use_type', lang('Usage_threshold'), 0)
                ->setOptions([
                    ['value' => 0, 'label' => lang('No_threshold')],
                    ['value' => 1, 'label' => lang('With_threshold')],
                ])->appendControl(0, [
                    Elm::hidden('use_min_price', 0)
                ])->appendControl(1, [
                    Elm::number('use_min_price', lang('Minimum_spend_for_the_coupon'))->min(0)->required(),
                ]),
            Elm::radio('coupon_type', lang('Expiry_date_of_use'), 0)
                ->setOptions([
                    ['value' => 0, 'label' => lang('days')],
                    ['value' => 1, 'label' => lang('time_period')],
                ])->control([
                    [
                        'value' => 0,
                        'rule' => [
                            Elm::number('coupon_time', ' ', 0)->min(0)->required(),
                        ]
                    ],
                    [
                        'value' => 1,
                        'rule' => [
                            Elm::dateTimeRange('use_start_time', ' ')->required(),
                        ]
                    ],
                ]),
            Elm::radio('is_timeout', lang('collection_time'), 0)->options([['label' => lang('limited_time'), 'value' => 1], ['label' => lang('unlimited_time'), 'value' => 0]])
                ->appendControl(1, [Elm::dateTimeRange('range_date', ' ')->placeholder(lang('valid_indefinitely'))]),
            Elm::radio('send_type', lang('type'), 0)->setOptions([
                ['value' => 0, 'label' => lang('redeem')],
//                ['value' => 1, 'label' => '消费满赠'],
                ['value' => 2, 'label' => lang('New_member_voucher')],
                ['value' => 3, 'label' => lang('Gift_voucher')]
            ])->appendControl(1, [Elm::number('full_reduction', lang('Minimum_purchase_amount_for_a_free_gift'), 0)->min(0)->placeholder(lang('Minimum_spending_amount_for_receiving_a_gift_coupon'))]),
            Elm::radio('is_limited', lang('Is_it_limited_quantity'), 0)->options([['label' => lang('Limited_quantity'), 'value' => 1], ['label' => lang('Unlimited_quantity'), 'value' => 0]])
                ->appendControl(1, [Elm::number('total_count', lang('Quantity_released'), 0)->min(0)]),
            Elm::number('sort', lang('sort'), 0),
            Elm::radio('status', lang('Status'), 1)->options([['label' => lang('Open'), 'value' => 1], ['label' => lang('Closed'), 'value' => 0]]),
        ])->setTitle(lang('Release_Coupons'));
    }

    public function receiveCoupon($id, $uid)
    {
        $coupon = $this->dao->validCoupon($id, $uid);
        if (!$coupon)
            throw new ValidateException('优惠券失效');
        if (!is_null($coupon['issue']))
            throw new ValidateException('优惠券已领取');
        $this->sendCoupon($coupon, $uid);
    }

    public function sendCoupon(StoreCoupon $coupon, $uid, $type = 'receive')
    {
        Db::transaction(function () use ($uid, $type, $coupon) {
            $this->preSendCoupon($coupon, $uid, $type);
            app()->make(StoreCouponIssueUserRepository::class)->issue($coupon['coupon_id'], $uid);
            if ($coupon->is_limited) {
                $coupon->remain_count--;
                $coupon->save();
            }
        });
    }

    public function preSendCoupon(StoreCoupon $coupon, $uid, $type = 'send')
    {
        $data = $this->createData($coupon, $uid, $type);
        return app()->make(StoreCouponUserRepository::class)->create($data);
    }

    public function createData(StoreCoupon $coupon, $uid, $type = 'send')
    {
        $data = [
            'uid' => $uid,
            'coupon_title' => $coupon['title'],
            'coupon_title_english' => $coupon['title_english'],
            'coupon_title_spanish' => $coupon['title_spanish'],
            'coupon_price' => $coupon['coupon_price'],
            'use_min_price' => $coupon['use_min_price'],
            'type' => $type,
            'coupon_id' => $coupon['coupon_id'],
            'mer_id' => $coupon['mer_id']
        ];
        if ($coupon['coupon_type'] == 1) {
            $data['start_time'] = $coupon['use_start_time'];
            $data['end_time'] = $coupon['use_end_time'];
        } else {
            $data['start_time'] = date('Y-m-d H:i:s');
            $data['end_time'] = date('Y-m-d H:i:s', strtotime("+ {$coupon['coupon_time']}day"));
        }
        return $data;
    }

    /**
     * TODO 优惠券发送费多用户
     * @param $uid
     * @param $id
     * @author Qinii
     * @day 2020-06-19
     */
    public function sendCouponByUser($uid, $id)
    {
        foreach ($uid as $item) {
            $coupon = $this->dao->validCoupon($id, $item);
            if (!$coupon || !is_null($coupon['issue']))
                continue;
            if ($coupon->is_limited && 0 == $coupon->remain_count)
                continue;
            $this->sendCoupon($coupon, $item);
        }
    }

    public function updateForm(int $merId, int $id)
    {
        $data = $this->dao->getWhere(['mer_id' => $merId, 'coupon_id' => $id]);
        if (!$data) throw new ValidateException(lang('Data_does_not_exist'));

        $form = Elm::createForm(Route::buildUrl('systemCouponUpdate', ['id' => $id])->build());
        $form->setRule([
            Elm::input('title', lang('Coupon_Name'), $data['title']),
            Elm::input('title_english', lang('Coupon_Name').lang('_en'), $data['title_english']),
            Elm::input('title_spanish', lang('Coupon_Name').lang('_sp'), $data['title_spanish']),
        ]);
        return $form->setTitle(lang('Edit_Coupon_Name'));
    }
}
