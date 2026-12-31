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


namespace app\controller\api\user;


use crmeb\basic\BaseController;
use app\common\repositories\system\groupData\GroupDataRepository;
use app\common\repositories\user\UserRechargeRepository;
use app\common\repositories\user\UserRepository;
use app\common\repositories\wechat\WechatUserRepository;
use crmeb\services\WechatService;
use think\App;

class UserRecharge extends BaseController
{
    protected $repository;

    public function __construct(App $app, UserRechargeRepository $repository)
    {
        parent::__construct($app);
        $this->repository = $repository;
    }

    public function brokerage(UserRepository $userRepository)
    {
        $brokerage = (float)$this->request->param('brokerage');
        if ($brokerage <= 0)
            return app('json')->fail(lang('Please_enter_the_correct_recharge_amount'));
        $user = $this->request->userInfo();
        if ($user->brokerage_price < $brokerage)
            return app('json')->fail(lang('The_remaining_commission_available_is_insufficient') . $brokerage);
        $config = systemConfig(['recharge_switch', 'balance_func_status']);
        if (!$config['recharge_switch'] || !$config['balance_func_status'])
            return app('json')->fail(lang('up_function_has_been_disabled'));
        $userRepository->switchBrokerage($user, $brokerage);
        return app('json')->success(lang('Conversion_success'));
    }

    public function recharge(GroupDataRepository $groupDataRepository)
    {
        [$type, $price, $rechargeId, $return_url] = $this->request->params(['type', 'price', 'recharge_id', 'return_url'], true);

        if (!in_array($type, ['weixin', 'routine', 'h5', 'alipay', 'alipayQr', 'weixinQr','paypal','paypalQr','Mercado','Visa','OXXO']))
            return app('json')->fail(lang('Please_select_the_correct_method_of_payment'));
        $app = $this->request->isApp();
        $user = $this->request->userInfo();
        $wechatUserId = $user['wechat_user_id'];
        if (!$wechatUserId && in_array($type, ['weixin', 'routine']) && !$app)
            return app('json')->fail(lang('Please_connect_with_wechat') . ($type == 'weixin' ? lang('Official_Accounts') : lang('applet')) . '!');
        $config = systemConfig(['store_user_min_recharge', 'recharge_switch', 'balance_func_status']);
        if (!$config['recharge_switch'] || !$config['balance_func_status'])
            return app('json')->fail(lang('The_balance_top-up_function_has_been_disabled'));
        if ($rechargeId) {
            if (!intval($rechargeId))
                return app('json')->fail(lang('Please_select_the_recharge_amount'));
            $rule = $groupDataRepository->merGet(intval($rechargeId), 0);
            if (!$rule || !isset($rule['price']) || !isset($rule['give']))
                return app('json')->fail(lang('The_top_up_method_you_selected_has_been_removed_from_the_shelves'));
            $give = floatval($rule['give']);
            $price = floatval($rule['price']);
            if ($price <= 0)
                return app('json')->fail(lang('Please_enter_the_correct_recharge_amount'));
        } else {
            $price = floatval($price);
            if ($price <= 0)
                return app('json')->fail(lang('Please_enter_the_correct_recharge_amount'));
            if ($price < $config['store_user_min_recharge'])
                return app('json')->fail(lang('Minimum_prepaid') . floatval($config['store_user_min_recharge']));
            $give = 0;
        }
        $address = $this->repository->getAddress($this->request->uid());
        if($address->isEmpty()) return app('json')->fail(lang('Please_add_the_shipping_address_first'));
        $user['real_name'] = $address[0]['real_name'];
        $user['addres'] = $address[0]['province'].$address[0]['city'].$address[0]['district'].$address[0]['detail'];
        $recharge = $this->repository->create($this->request->uid(), $price, $give, $type);
        return app('json')->success($this->repository->pay($type, $user, $recharge, $return_url, $app));
    }
}
