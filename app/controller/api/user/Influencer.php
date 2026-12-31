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


use app\common\repositories\store\order\StoreOrderNoRepository;
use app\common\repositories\store\shipping\InfluencerBillRepository;
use app\common\repositories\store\shipping\InfluencerFinancialRepository;
use app\common\repositories\store\shipping\InfluencerLinkRepository;
use app\common\repositories\store\shipping\InfluencerOrderRepository;
use app\common\repositories\store\shipping\InfluencerProfileRepository;
use app\common\repositories\store\shipping\InfluencerRepository;
use app\common\repositories\store\shipping\InfluencerSampleRepository;
use app\common\repositories\store\product\ProductRepository;
use app\common\repositories\store\StoreCategoryRepository;
use crmeb\basic\BaseController;
use DomainException;
use think\App;

class Influencer extends BaseController
{
    public $repository;

    public function __construct(App $app, InfluencerRepository $repository)
    {
        parent::__construct($app);
        $this->repository = $repository;
    }

    public function edit()
    {
        $id = $this->request->iid();
        $data = $this->request->params(['name','phone','password','country','channel','social_media_link']);
        if (!$id) return app('json')->fail(lang('The_user_does_not_exist'));
        if(empty($data)) return app('json')->fail(lang('parameter_error'));
        if (!empty($data['password'])) {
            $data['password'] = $this->repository->encodePassword($data['password']);
        }else{
            unset($data['password']);
        }
        $this->repository->update($id,$data);
        return app('json')->success(lang('modify_successfully'));
    }

    public function profile(InfluencerProfileRepository $profiles)
    {
        try {
            return app('json')->success($profiles->profile((int)$this->request->iid()));
        } catch (DomainException $e) {
            return app('json')->fail($e->getMessage());
        }
    }

    public function agreement(InfluencerProfileRepository $profiles)
    {
        return app('json')->success($profiles->influencerAgreement((int)$this->request->iid()));
    }

    public function saveProfile(InfluencerProfileRepository $profiles)
    {
        $data = $this->request->params(['name', 'phone', 'country', 'channel']);
        $channels = $this->request->param('channels');
        if ($channels !== null) {
            $data['channels'] = $channels;
        }
        try {
            $profiles->saveBasic((int)$this->request->iid(), $data);
            return app('json')->success('个人资料已保存');
        } catch (DomainException $e) {
            return app('json')->fail($e->getMessage());
        }
    }

    public function socialAccounts(InfluencerProfileRepository $profiles)
    {
        return app('json')->success(['list' => $profiles->socialAccounts((int)$this->request->iid())]);
    }

    public function addSocialAccount(InfluencerProfileRepository $profiles)
    {
        $data = $this->request->params(['platform', 'profile_url', 'follower_count']);
        try {
            $id = $profiles->addSocialAccount((int)$this->request->iid(), $data);
            return app('json')->success(['social_account_id' => $id], '社媒账号已添加');
        } catch (DomainException $e) {
            return app('json')->fail($e->getMessage());
        }
    }

    public function deleteSocialAccount($id, InfluencerProfileRepository $profiles)
    {
        if (!$profiles->deleteSocialAccount((int)$this->request->iid(), (int)$id)) {
            return app('json')->fail('社媒账号不存在');
        }
        return app('json')->success('社媒账号已删除');
    }

    public function updateSocialAccount($id, InfluencerProfileRepository $profiles)
    {
        $data = $this->request->params(['platform', 'profile_url', 'follower_count']);
        try {
            if (!$profiles->updateSocialAccount((int)$this->request->iid(), (int)$id, $data)) {
                return app('json')->fail('社媒账号不存在');
            }
            return app('json')->success('社媒账号已更新');
        } catch (DomainException $e) {
            return app('json')->fail($e->getMessage());
        }
    }

    public function payoutProfile(InfluencerProfileRepository $profiles)
    {
        return app('json')->success($profiles->payoutProfile((int)$this->request->iid()));
    }

    public function savePayoutProfile(InfluencerProfileRepository $profiles)
    {
        $data = $this->request->params(['account_holder', 'clabe', 'rfc', 'bank_name']);
        try {
            $profiles->savePayoutProfile((int)$this->request->iid(), $data);
            return app('json')->success($profiles->payoutProfile((int)$this->request->iid()), '收款资料已保存');
        } catch (DomainException $e) {
            return app('json')->fail($e->getMessage());
        }
    }

    public function sampleAddress(InfluencerProfileRepository $profiles)
    {
        return app('json')->success($profiles->sampleAddress((int)$this->request->iid()));
    }

    public function saveSampleAddress(InfluencerProfileRepository $profiles)
    {
        $data = $this->request->params([
            'recipient_name', 'phone', 'street', 'neighborhood',
            'city', 'state', 'postal_code', 'country'
        ]);
        try {
            $profiles->saveSampleAddress((int)$this->request->iid(), $data);
            return app('json')->success($profiles->sampleAddress((int)$this->request->iid()), '寄样地址已保存');
        } catch (DomainException $e) {
            return app('json')->fail($e->getMessage());
        }
    }

    public function getInfo(){
        $influencer = $this->request->influencerInfo();
        $financial = app()->make(InfluencerFinancialRepository::class);
        $financialRepository = app()->make(InfluencerProfileRepository::class);
        $linkList = app()->make(InfluencerLinkRepository::class)->fidGetLink((int)$this->request->iid());
        $linkIds = [];
        foreach ($linkList as $link) {
            $linkIds[] = (int)$link['influencer_link_id'];
        }
        $unpaidStats = app()->make(InfluencerOrderRepository::class)
            ->idGetLinkInfo($linkIds, (int)$this->request->iid());
        $pendingAmount = max(
            (float)($influencer['congelation'] ?? 0),
            $financial->pendingAmount((int)$this->request->iid())
        );
        $influencer['pending_withdrawal'] = round($pendingAmount, 2);
        $influencer['unpaid_order_amount'] = (float)$unpaidStats['unpaid_amount'];
        $influencer['unpaid_commission'] = (float)$unpaidStats['unpaid_commission'];
        $influencer['pending_payment_amount'] = round($financial->pendingPaymentAmount((int)$this->request->iid()), 2);
        $influencer['withdrawable_balance'] = round(max(0, (float)$influencer['balance'] - $pendingAmount), 2);
        $influencer['pending_settlement_commission'] = round((float)($influencer['frozen_balance'] ?? 0), 2);
        $influencer['cumulative_commission'] = round((float)($influencer['total_commission'] ?? 0), 2);
        $influencer['paid_withdrawal_amount'] = round($financial->paidAmount((int)$this->request->iid()), 2);
        $influencer['withdrawal_policy'] = [
            'minimum_amount' => 1000,
            'small_amount_allowed' => true,
            'small_amount_frequency' => 'weekly',
            'automatic_payout_enabled' => false
        ];
        $influencer['payout_profile'] = $financialRepository->payoutProfile((int)$this->request->iid());
        return app('json')->success($influencer);
    }

    public function linkList(){
        [$page , $limit] = $this->getPage();
        $where['influencer_id'] = $this->request->iid();
        $link = app()->make(InfluencerLinkRepository::class);
        $data = $link->v3Search($where, $page, $limit, (int)$where['influencer_id']);
        $product = app()->make(ProductRepository::class);
        $category = app()->make(StoreCategoryRepository::class);
        $lang = get_multi_lang();
        $links = $data['list'];
        foreach($links as $k=>$v){
            if($v['link_type'] == 2){
                $categoryInfo = $category->get($v['type_id']);
                if($lang != 'chinese'){
                    $links[$k]['cate_name'] = $categoryInfo["cate_name_$lang"] ?? '';
                }else{
                    $links[$k]['cate_name'] = $categoryInfo["cate_name"] ?? '';
                }
                $links[$k]['show_img'] = $categoryInfo['show_img'] ?? '';
            }elseif ($v['link_type'] == 3){
                $productInfo = $product->get($v['type_id']);
                if($lang != 'chinese'){
                    $links[$k]['product_name'] = $productInfo["store_name_$lang"] ?? '';
                }else{
                    $links[$k]['product_name'] = $productInfo["store_name"] ?? '';
                }
                $links[$k]['product_image'] = $productInfo['image'] ?? '';
            }
        }
        $data['list'] = $links;
        return app('json')->success($data);

        $id = $this->request->iid();
        $influencerLink = app()->make(InfluencerLinkRepository::class);
        $links = $influencerLink->fidGetLink($id);
        $product = app()->make(ProductRepository::class);
        $category = app()->make(StoreCategoryRepository::class);
        $lang = get_multi_lang();
        foreach($links as $k=>$v){
            if($v['link_type'] == 2){
                $categoryInfo = $category->get($v['type_id']);
                if($lang != 'chinese'){
                    $links[$k]['cate_name'] = $categoryInfo["cate_name_$lang"] ?? '';
                }else{
                    $links[$k]['cate_name'] = $categoryInfo["cate_name"] ?? '';
                }
                $links[$k]['show_img'] = $categoryInfo['show_img'] ?? '';
            }elseif ($v['link_type'] == 3){
                $productInfo = $product->get($v['type_id']);
                if($lang != 'chinese'){
                    $links[$k]['product_name'] = $productInfo["store_name_$lang"] ?? '';
                }else{
                    $links[$k]['product_name'] = $productInfo["store_name"] ?? '';
                }
                $links[$k]['product_image'] = $productInfo['image'] ?? '';
            }
        }
        return app('json')->success($links);
    }

    /**
     * @return mixed
     */
    public function addLink(){
        $link = app()->make(InfluencerLinkRepository::class);
        $data = $this->request->params(['influencer_id','utm_source','link_type','type_id']);
        $data['influencer_id'] = $this->request->iid();
        $influencer = $this->repository->idGet($data['influencer_id']);
        if($influencer['status'] != 1){
            return app('json')->fail(lang('account_do_not'));
        }
        $code = $this->createAffiliateCode();
        $data['link_code'] = $code;
        $data['commission_rate'] = $influencer['commission_rate'];
        if(($influencer['promotion_amount2'] > 0) && ($influencer['promotion_amount2'] < $influencer['total_promotion_money']) && $influencer['commission_rate2']){
            $data['commission_rate'] = $influencer['commission_rate2'];
        }
        if(($influencer['promotion_amount3'] > 0) && ($influencer['promotion_amount3'] < $influencer['total_promotion_money']) && $influencer['commission_rate3']){
            $data['commission_rate'] = $influencer['commission_rate3'];
        }

        if($data['link_type'] == 1){
            $data['ref_url'] = "https://www.leiej.com?influencer=".$code;
            $data['original_url'] = "https://www.leiej.com";
        }elseif ($data['link_type'] == 2){
            $data['ref_url'] = "https://www.leiej.com/goods_cate?sid={$data['type_id']}&influencer=".$code .'&'.'utm='.$data['utm_source'];
            $data['original_url'] = "https://www.leiej.com/goods_cate?sid={$data['type_id']}";
        }else{
            $data['ref_url'] = "https://www.leiej.com/goods_detail/{$data['type_id']}/".$code .'/' . $data['utm_source'];
            $data['original_url'] = "https://www.leiej.com/goods_detail/{$data['type_id']}";
        }
        $data['status'] = 1;
        $success = $link->create($data);
        if($success){
            return app('json')->success(lang('successfully_added'));
        }else{
            return app('json')->fail(lang('fail'));
        }

    }

    /**
     * @param $id
     * @return mixed
     */
    public function editLink($id){
        $link = app()->make(InfluencerLinkRepository::class);
        $data = $this->request->params(['utm_source','link_type','type_id']);
        $influencerLink = $link->idGet($id);

        if (!$influencerLink || (int)$influencerLink['influencer_id'] !== (int)$this->request->iid()) {
            return app('json')->fail(lang('Data_does_not_exist'));
        }
        $influencer = $this->repository->idGet($influencerLink['influencer_id']);
        if($influencer['status'] != 1){
            return app('json')->fail(lang('account_do_not'));
        }
        $code = $influencerLink['link_code'];
        if($data['link_type'] == 1){
            $data['ref_url'] = "https://www.leiej.com?influencer=".$code;
            $data['original_url'] = "https://www.leiej.com";
        }elseif ($data['link_type'] == 2){
            $data['ref_url'] = "https://www.leiej.com/goods_cate?sid={$data['type_id']}&influencer=".$code .'&'.'utm='.$data['utm_source'];
            $data['original_url'] = "https://www.leiej.com/goods_cate?sid={$data['type_id']}";
        }else{
            $data['ref_url'] = "https://www.leiej.com/goods_detail/{$data['type_id']}/".$code .'/' . $data['utm_source'];
            $data['original_url'] = "https://www.leiej.com/goods_detail/{$data['type_id']}";
        }
        $success = $link->update($id,$data);
        if($success){
            return app('json')->success(lang('successfully_added'));
        }else{
            return app('json')->fail(lang('fail'));
        }
    }

    /**
     * @param $id
     * @return mixed
     */
    public function deleteLink($id)
    {
        $link = app()->make(InfluencerLinkRepository::class);
        $influencerLink = $link->idGet($id);
        if (!$influencerLink || (int)$influencerLink['influencer_id'] !== (int)$this->request->iid())
            return app('json')->fail(lang('Data_does_not_exist'));

        $link->delete($id);
        return app('json')->success(lang('successfully_delete'));

    }

    /**
     * @return mixed
     */
    public function influencerLogout()
    {
        $this->repository->clearToken($this->request->token());
        return app('json')->success(lang('log_out'));
    }


    public function linkPerf(){
        [$page, $limit] = $this->getPage();
        $where = $this->request->params(['date']);
        $id = $this->request->iid();
        $influencerLink = app()->make(InfluencerLinkRepository::class);
        $list = $influencerLink->v3Search($where,$page,$limit,$id);
        $list['summary'] = $this->linkPerformanceSummary((int)$id, (string)($where['date'] ?? ''));
        return app('json')->success($list);
    }

    public function financialList(){
        [$page, $limit] = $this->getPage();
        $where = $this->request->params(['date']);
        $id = $this->request->iid();
        $financial = app()->make(InfluencerFinancialRepository::class);
        $where['influencer_id'] = $id;
        $list = $financial->search($where,$page,$limit);
        return app('json')->success($list);
    }

    /**
     * @return mixed
     */
    public function addFinancial(){
        $financial = app()->make(InfluencerFinancialRepository::class);
        $profiles = app()->make(InfluencerProfileRepository::class);
        $data = $this->request->params([
            'money', 'account_name', 'bank_name', 'account_number', 'payment_method',
            'account_holder', 'clabe', 'rfc'
        ]);
        $money = trim((string)($data['money'] ?? ''));
        if (!preg_match('/^(?:0|[1-9]\d*)(?:\.\d{1,2})?$/', $money) || (float)$money <= 0) {
            return app('json')->fail(lang('parameter_error'));
        }
        $id = (int)$this->request->iid();
        $payoutProfile = $profiles->payoutProfile($id, true);
        if (!$payoutProfile['configured'] && !empty($data['account_name']) && !empty($data['account_number'])) {
            $data['account_holder'] = $data['account_name'];
            $data['clabe'] = $data['account_number'];
        }
        if (!$payoutProfile['configured'] && !empty($data['account_holder']) && !empty($data['clabe'])) {
            try {
                $profiles->savePayoutProfile($id, $data);
            } catch (DomainException $e) {
                return app('json')->fail($e->getMessage());
            }
            $payoutProfile = $profiles->payoutProfile($id, true);
        }
        if (!$payoutProfile['configured']) {
            return app('json')->fail('请先完善收款人和18位CLABE收款资料');
        }
        $paymentMethod = trim((string)($data['payment_method'] ?? 'bank_transfer'));
        if ($paymentMethod === '') $paymentMethod = 'bank_transfer';
        $data['money'] = round((float)$money, 2);
        $financial_account = [
            'name' => $payoutProfile['account_holder'],
            'bank' => $payoutProfile['bank_name'],
            'bank_code' => $payoutProfile['clabe'],
            'rfc' => $payoutProfile['rfc']
        ];
        $insert['influencer_id'] = $id;
        $insert['influencer_account'] = json_encode($financial_account);
        $insert['money'] = $data['money'];
        $insert['payment_method'] = $paymentMethod;
        $insert['financial_sn'] = $this->getNewNo();
        $insert['status'] = 0;
        $insert['financial_status'] = 0;
        $success = $financial->createWithdrawal((int)$id, $insert);
        if($success){
            return app('json')->success(lang('successfully_added'));
        }else{
            return app('json')->fail(lang('fail'));
        }
    }

    /**
     * @return string
     */
    public function getNewNo()
    {
        list($msec, $sec) = explode(' ', microtime());
        $msectime = number_format((floatval($msec) + floatval($sec)) * 1000, 0, '', '');
        return 'IF' . $msectime . mt_rand(10000, max(intval($msec * 10000) + 10000, 98369));
    }

    /**
     * @return mixed
     */
    public function orderList(){
        [$page, $limit] = $this->getPage();
        $where = $this->request->params(['date', 'date_range', 'status', 'attribution_type', 'order_payment_status']);
        $id = $this->request->iid();
        $statusMap = [
            'unpaid' => 0,
            'pending_settlement' => 2,
            'frozen' => 2,
            'pending' => 2,
            'withdrawable' => 1,
            'offset' => 3
        ];
        if (isset($where['status']) && $where['status'] !== '' && $where['status'] !== 'all') {
            $status = (string)$where['status'];
            if ($status === 'paid' || $status === 'order_paid') {
                $where['order_paid'] = 2;
            } elseif ($status === 'order_unpaid') {
                $where['order_paid'] = 0;
            } elseif (isset($statusMap[$status])) {
                $where['settle_status'] = $statusMap[$status];
            } elseif (in_array($status, ['0', '1', '2', '3'], true)) {
                $where['settle_status'] = (int)$status;
            } else {
                return app('json')->fail('订单佣金状态无效');
            }
        }
        unset($where['status']);
        $paymentStatus = (string)($where['order_payment_status'] ?? '');
        if ($paymentStatus !== '') {
            if (!in_array($paymentStatus, ['paid', 'unpaid'], true)) {
                return app('json')->fail('订单支付状态无效');
            }
            $where['order_paid'] = $paymentStatus === 'paid' ? 2 : 0;
        }
        unset($where['order_payment_status']);
        if (isset($where['date_range']) && !in_array((string)$where['date_range'], ['7', '30'], true)) {
            unset($where['date_range']);
        }

        $link = app()->make(InfluencerLinkRepository::class);
        $linkList = $link->getLinks($id);
        $linkIds = [];
        foreach ($linkList as $k=>$v){
            $linkIds[] = $v['influencer_link_id'];
        }
        $where['influencer_link_id'] = $linkIds;
        $where['influencer_id'] = (int)$id;
        $order = app()->make(InfluencerOrderRepository::class);
        $list = $order->search($where,$page,$limit);
        return app('json')->success($list);
    }

    public function orderDetail($id)
    {
        $detail = app()->make(InfluencerOrderRepository::class)->detail(
            (int)$id,
            (int)$this->request->iid()
        );
        if (!$detail) {
            return app('json')->fail('推广订单不存在');
        }
        return app('json')->success($detail);
    }

    /**
     * @return mixed
     */
    public function billList(){
        [$page, $limit] = $this->getPage();
        $where = $this->request->params(['date']);
        $id = $this->request->iid();
        $bill = app()->make(InfluencerBillRepository::class);
        $where['influencer_id'] = $id;
        $list = $bill->search($where,$page,$limit);
        return app('json')->success($list);
    }

    public function createAffiliateCode($length=6)
    {

        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $attempt = 0;
        $link = app()->make(InfluencerLinkRepository::class);
        do {
            $code = '';
            for ($i = 0; $i < $length; $i++) {
                $code .= $chars[random_int(0, strlen($chars) - 1)];
            }
            $attempt++;
            $exists = $link->fieldExists('link_code',$code);
        } while ($exists && $attempt < 50);

        if ($exists) {
            throw new \Exception('生成推广码失败，请重试');
        }
        return $code;
    }


    public function linkKpi(){
        [$page , $limit] = $this->getPage();
        $where['influencer_id'] = $this->request->iid();
        $link = app()->make(InfluencerLinkRepository::class);
        $data = $link->v3Search($where, $page, $limit, (int)$where['influencer_id']);
        $data['summary'] = $this->linkPerformanceSummary((int)$where['influencer_id'], (string)($where['date'] ?? ''));
        $product = app()->make(ProductRepository::class);
        $category = app()->make(StoreCategoryRepository::class);
        $lang = get_multi_lang();
        $links = $data['list'];
        foreach($links as $k=>$v){
            if($v['link_type'] == 2){
                $categoryInfo = $category->get($v['type_id']);
                if($lang != 'chinese'){
                    $links[$k]['cate_name'] = $categoryInfo["cate_name_$lang"] ?? '';
                }else{
                    $links[$k]['cate_name'] = $categoryInfo["cate_name"] ?? '';
                }
                $links[$k]['show_img'] = $categoryInfo['show_img'] ?? '';
            }elseif ($v['link_type'] == 3){
                $productInfo = $product->get($v['type_id']);
                if($lang != 'chinese'){
                    $links[$k]['product_name'] = $productInfo["store_name_$lang"] ?? '';
                }else{
                    $links[$k]['product_name'] = $productInfo["store_name"] ?? '';
                }
                $links[$k]['product_image'] = $productInfo['image'] ?? '';
            }
        }
        $data['list'] = $links;
        return app('json')->success($data);
    }

    private function linkPerformanceSummary(int $influencerId, string $date): array
    {
        $filters = ['influencer_id' => $influencerId];
        if ($date !== '') {
            $filters['date'] = $date;
        }
        return app()->make(\app\common\repositories\store\shipping\InfluencerDashboardRepository::class)
            ->influencerSummary($filters);
    }

    public function sampleProducts(InfluencerSampleRepository $sampleRepository)
    {
        [$page, $limit] = $this->getPage();
        $keyword = trim((string)$this->request->param('keyword', ''));
        return app('json')->success($sampleRepository->sampleableProducts($keyword, $page, $limit));
    }

    public function applySample(InfluencerSampleRepository $sampleRepository)
    {
        $data = $this->request->params(['product_id', 'address_id', 'quantity', 'remark']);
        try {
            $applicationId = $sampleRepository->apply(
                (int)$this->request->iid(),
                (int)($data['product_id'] ?? 0),
                (int)($data['address_id'] ?? 0),
                isset($data['quantity']) ? (int)$data['quantity'] : 1,
                trim((string)($data['remark'] ?? ''))
            );
        } catch (DomainException $e) {
            return app('json')->fail($e->getMessage());
        }
        return app('json')->success(['application_id' => $applicationId], '寄样申请已提交');
    }

    public function sampleList(InfluencerSampleRepository $sampleRepository)
    {
        [$page, $limit] = $this->getPage();
        $filters = ['influencer_id' => (int)$this->request->iid()];
        $status = $this->request->param('status', '');
        if ($status !== '') {
            $filters['status'] = $status;
        }
        return app('json')->success($sampleRepository->requestList($filters, $page, $limit));
    }

    public function sampleDetail($applicationId, InfluencerSampleRepository $sampleRepository)
    {
        $application = $sampleRepository->getApplication(
            (int)$applicationId,
            (int)$this->request->iid()
        );
        if (!$application) {
            return app('json')->fail('寄样申请不存在');
        }
        return app('json')->success($application);
    }

    public function cancelSample($applicationId, InfluencerSampleRepository $sampleRepository)
    {
        try {
            $sampleRepository->cancel((int)$applicationId, (int)$this->request->iid());
        } catch (DomainException $e) {
            return app('json')->fail($e->getMessage());
        }
        return app('json')->success('寄样申请已取消');
    }

    public function sampleTracking($applicationId, InfluencerSampleRepository $sampleRepository)
    {
        $application = $sampleRepository->getApplication(
            (int)$applicationId,
            (int)$this->request->iid()
        );
        if (!$application || (int)$application['status'] !== 2 || !$application['tracking_number']) {
            return app('json')->fail('物流信息暂不可用');
        }
        try {
            return app('json')->success($sampleRepository->trackingInfo($application['tracking_number']));
        } catch (DomainException $e) {
            return app('json')->fail($e->getMessage());
        }
    }
}
