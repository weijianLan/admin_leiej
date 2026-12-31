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

namespace app\controller\admin\store;

use app\common\repositories\store\order\StoreOrderNoRepository;
use catcher\CatchResponse;
use FormBuilder\Exception\FormBuilderException;
use think\App;
use crmeb\basic\BaseController;
use app\common\repositories\store\shipping\InfluencerRepository as repository;
use app\common\repositories\store\shipping\InfluencerLinkRepository;
use app\common\repositories\store\shipping\InfluencerDashboardRepository;
use app\common\repositories\store\shipping\InfluencerSampleRepository;
use app\common\repositories\store\shipping\InfluencerProfileRepository;
use think\db\exception\DbException;
use think\facade\Db;
use DomainException;

class Influencer extends BaseController
{
    /**
     * @var repository
     */
    protected $repository;

    /**
     * ExpressMoney constructor.
     * @param App $app
     * @param repository $repository
     */
    public function __construct(App $app, repository $repository)
    {
        parent::__construct($app);
        $this->repository = $repository;
    }

    /**
     * @return mixed
     * @author Blue
     * @day  2026/7/23
     */
    public function lst()
    {
        [$page , $limit] = $this->getPage();
        $where = $this->request->params(['keyword','influencer_id','status','sort_field','sort_order']);
        return app('json')->success($this->repository->search($where, $page, $limit));
    }

    public function agreement(InfluencerProfileRepository $profiles)
    {
        return app('json')->success($profiles->agreement());
    }

    public function saveAgreement(InfluencerProfileRepository $profiles)
    {
        $data = $this->request->params(['content_spanish', 'content_english', 'content_chinese']);
        try {
            $profiles->saveAgreement($data);
            return app('json')->success('达人合作协议已保存');
        } catch (DomainException $e) {
            return app('json')->fail($e->getMessage());
        }
    }

    public function dashboard()
    {
        [$page, $limit] = $this->getPage();
        $filters = $this->request->params([
            'date_start',
            'date_end',
            'date_basis',
            'channel',
            'influencer_id',
            'link_id',
            'product_id',
            'category_id',
            'order_status',
            'settle_status',
            'sales_min',
            'sales_max',
            'commission_min',
            'commission_max',
            'sort_by',
            'sort_order',
            'report_limit',
            'ranking_page',
            'link_page'
        ]);
        return app('json')->success(
            app()->make(InfluencerDashboardRepository::class)->dashboard($filters, $page, $limit)
        );
    }

    public function channelPerformance($id)
    {
        if(!$this->repository->fieldExists('influencer_id', $id))
            return app('json')->fail(lang('Data_does_not_exist'));

        $list = app()->make(InfluencerLinkRepository::class)->channelPerformance((int)$id);
        return app('json')->success(['list' => $list]);
    }

    public function detail($id)
    {
        return app('json')->success($this->repository->get($id));
    }

    /**
     * @return mixed
     * @author Blue
     * @day  2026/7/23
     */
    public function create()
    {
        $data = $this->request->params(['name','phone','email','password','country','channel','social_media_link',
            'discount','commission_rate','promotion_amount','commission_rate2',
            'promotion_amount2','commission_rate3','promotion_amount3','remark']);
        if(empty($data['name']))
            return app('json')->fail(lang('influencer_name'));
        if(empty($data['email']))
            return app('json')->fail(lang('influencer_email'));
        if(empty($data['password']))
            return app('json')->fail(lang('influencer_psw'));
        if (!isset($data['discount']) || !is_numeric($data['discount']) || (float)$data['discount'] < 0 || (float)$data['discount'] > 100)
            return app('json')->fail('达人优惠码成交价比例须为0到100之间的数字');
        $data['discount'] = (float)$data['discount'];
        $in = $this->repository->emailFind($data['email']);
        if(!empty($in)){
            return app('json')->fail(lang('The_user_already_exists'));
        }
        $data['ref_code'] = $this->createAffiliateCode(6);
        $data['status'] = 1;
        $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
        $this->repository->create($data);
        return app('json')->success(lang('successfully_added'));
    }


    public function update($id)
    {
        $data = $this->request->params(['name','phone','email','password','country','channel','social_media_link',
            'discount','commission_rate','promotion_amount','commission_rate2',
            'promotion_amount2','commission_rate3','promotion_amount3','remark','status']);
        if(!$this->repository->fieldExists('influencer_id',$id))
            return app('json')->fail(lang('Data_does_not_exist'));
        if(empty($data['name']))
            return app('json')->fail(lang('influencer_name'));
        if (isset($data['status'])) {
            $data['status'] = (int)$data['status'];
            if (!in_array($data['status'], [1, 2, 3], true))
                return app('json')->fail('达人合作状态无效');
        } else {
            unset($data['status']);
        }
        if (isset($data['discount'])) {
            if (!is_numeric($data['discount']) || (float)$data['discount'] < 0 || (float)$data['discount'] > 100)
                return app('json')->fail('达人优惠码成交价比例须为0到100之间的数字');
            $data['discount'] = (float)$data['discount'];
        } else {
            unset($data['discount']);
        }
        if($data['password']){
            $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
        }else{
            unset($data['password']);
        }
        $this->repository->update($id,$data);
        return app('json')->success(lang('Edit_success'));
    }

    /**
     * @return mixed
     * @throws FormBuilderException
     * @author Blue
     * @day  2026/7/29
     */
    public function createForm()
    {
        return app('json')->success(formToData($this->repository->form($this->request->merId())));
    }

    /**
     * @param $id
     * @return mixed
     * @throws FormBuilderException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     * @author Blue
     * @day  2026/7/29
     */
    public function updateForm($id)
    {
        if(!$this->repository->fieldExists('influencer_id',$id))
            return app('json')->fail('数据不存在');
        return app('json')->success(formToData($this->repository->updateForm($this->request->merId(),$id)));
    }

    /**
     * @param $id
     * @return mixed
     * @throws DbException
     * @author Blue
     * @day  2026/7/23
     */
    public function delete($id)
    {
        if(!$this->repository->fieldExists('influencer_id',$id))
            return app('json')->fail(lang('Data_does_not_exist'));

        $this->repository->delete($id);
        return app('json')->success(lang('successfully_delete'));

    }

    public function auditForm($id)
    {
        if(!$this->repository->fieldExists('influencer_id',$id))
            return app('json')->fail('数据不存在');
        return app('json')->success(formToData($this->repository->auditForm($this->request->merId(),$id)));
    }

    public function auditSave($id)
    {
        $data = $this->request->params(['status','commission_rate','promotion_amount','commission_rate2',
            'promotion_amount2','commission_rate3','promotion_amount3','remark','cause']);
        if(!$this->repository->fieldExists('influencer_id',$id))
            return app('json')->fail(lang('Data_does_not_exist'));
        $this->repository->update($id,$data);
        return app('json')->success(lang('Edit_success'));
    }

    public function productCommissionList($id)
    {
        if(!$this->repository->fieldExists('influencer_id',$id))
            return app('json')->fail(lang('Data_does_not_exist'));

        $list = Db::name('influencer_product')
            ->where('influencer_id', $id)
            ->field('product_id,commission_rate')
            ->select()
            ->toArray();
        return app('json')->success(['list' => $list]);
    }

    public function saveProductCommission($id)
    {
        if(!$this->repository->fieldExists('influencer_id',$id))
            return app('json')->fail(lang('Data_does_not_exist'));

        $productId = (int)$this->request->param('product_id', 0);
        $commissionRate = $this->request->param('commission_rate', null);
        if($productId < 1 || !is_numeric($commissionRate) || !is_finite((float)$commissionRate)
            || (float)$commissionRate < 1 || (float)$commissionRate > 100)
            return app('json')->fail('产品及佣金比例须为1到100之间的数字');

        if(!Db::name('store_product')->where('product_id', $productId)->where('is_gift_bag', 0)->find())
            return app('json')->fail('产品不存在');

        $productCommission = Db::name('influencer_product')
            ->where('influencer_id', $id)
            ->where('product_id', $productId)
            ->find();
        $data = [
            'influencer_id' => $id,
            'product_id' => $productId,
            'commission_rate' => (float)$commissionRate
        ];
        if($productCommission) {
            Db::name('influencer_product')
                ->where('influencer_id', $id)
                ->where('product_id', $productId)
                ->update(['commission_rate' => $data['commission_rate']]);
        } else {
            Db::name('influencer_product')->insert($data);
        }
        return app('json')->success('商品佣金设置成功');
    }

    public function deleteProductCommission($id, $productId)
    {
        if(!$this->repository->fieldExists('influencer_id',$id))
            return app('json')->fail(lang('Data_does_not_exist'));

        $productId = (int)$productId;
        if($productId < 1)
            return app('json')->fail('产品参数无效');

        Db::name('influencer_product')
            ->where('influencer_id', $id)
            ->where('product_id', $productId)
            ->delete();
        return app('json')->success('商品佣金设置已删除');
    }

    public function sampleSkus($productId, InfluencerSampleRepository $sampleRepository)
    {
        return app('json')->success(['list' => $sampleRepository->skuList((int)$productId)]);
    }

    public function sampleRequests(InfluencerSampleRepository $sampleRepository)
    {
        [$page, $limit] = $this->getPage();
        $filters = $this->request->params(['status', 'keyword']);
        return app('json')->success($sampleRepository->requestList($filters, $page, $limit));
    }

    public function sampleReview($applicationId, InfluencerSampleRepository $sampleRepository)
    {
        $data = $this->request->params(['action', 'sku_unique', 'reject_reason']);
        try {
            $sampleRepository->review(
                (int)$applicationId,
                (int)$this->request->adminId(),
                (string)($data['action'] ?? ''),
                (string)($data['sku_unique'] ?? ''),
                trim((string)($data['reject_reason'] ?? ''))
            );
        } catch (DomainException $e) {
            return app('json')->fail($e->getMessage());
        }
        return app('json')->success('申请审核完成');
    }

    public function sampleShip($applicationId, InfluencerSampleRepository $sampleRepository)
    {
        $mode = (string)$this->request->param('mode', 'manual');
        $trackingNumber = trim((string)$this->request->param('tracking_number', ''));
        try {
            $sampleRepository->ship((int)$applicationId, $mode, $trackingNumber);
        } catch (DomainException $e) {
            return app('json')->fail($e->getMessage());
        }
        return app('json')->success($mode === 'auto' ? '已自动生成运单并发货' : '发货信息已保存');
    }

    public function sampleCancel($applicationId, InfluencerSampleRepository $sampleRepository)
    {
        try {
            $sampleRepository->cancel((int)$applicationId);
        } catch (DomainException $e) {
            return app('json')->fail($e->getMessage());
        }
        return app('json')->success('申请已取消，库存已恢复');
    }

    public function sampleTracking($applicationId, InfluencerSampleRepository $sampleRepository)
    {
        $application = $sampleRepository->getApplication((int)$applicationId);
        if (!$application || !$application['tracking_number']) {
            return app('json')->fail('物流单号不存在');
        }
        try {
            return app('json')->success($sampleRepository->trackingInfo($application['tracking_number']));
        } catch (DomainException $e) {
            return app('json')->fail($e->getMessage());
        }
    }

    /**
     * @Author:Blue
     * @Date: 2026/7/23
     * @param int $id
     * @return mixed
     * @throws DbException
     */
    public function switchStatus(int $id)
    {
        $status = $this->request->param('status', 1);
        if(!$this->repository->fieldExists('influencer_id',$id))
            return app('json')->fail(lang('Data_does_not_exist'));

        $this->repository->switchStatus($id, ['status' => $status]);
        return app('json')->success(lang('modify_successfully'));
    }

    public function options()
    {
        return app('json')->success($this->repository->getOptions());
    }

    public function createAffiliateCode($length=6)
    {

        $chars='ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        $code='';

        for($i=0;$i<$length;$i++){

            $code .= $chars[
            random_int(
                0,
                strlen($chars)-1
            )
            ];

        }

        return $code;
    }
}
