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

namespace app\controller\admin\order;

use app\common\repositories\store\order\StoreOrderRepository;
use app\common\repositories\store\shipping\InfluencerBillRepository;
use app\common\repositories\store\shipping\InfluencerLinkRepository;
use app\common\repositories\store\shipping\InfluencerOrderRepository;
use app\common\repositories\store\shipping\InfluencerRepository;
use app\common\repositories\store\shipping\OnlineCommissionRepository;
use crmeb\basic\BaseController;
use app\common\repositories\store\order\MerchantReconciliationorderRepository;
use app\common\repositories\store\order\MerchantReconciliationRepository;
use app\common\repositories\system\merchant\MerchantRepository;
use app\common\repositories\store\order\StoreRefundOrderRepository as repository;
use think\App;

class RefundOrder extends BaseController
{
    protected $repository;

    public function __construct(App $app,repository $repository)
    {
        parent::__construct($app);
        $this->repository = $repository;
    }


    public function lst($id)
    {
        [$page,$limit] = $this->getPage();
        $where['reconciliation_type'] = $this->request->param('status',1);
        $where['date'] = $this->request->param('date');
        $where['mer_id'] = $id;
        $where['status'] = 3;
        return app('json')->success($this->repository->getAdminList($where,$page,$limit));
    }

    public function markForm($id)
    {
        if(!$this->repository->getWhereCount([$this->repository->getPk() => $id]))
            return app('json')->fail('数据不存在');
        return app('json')->success(formToData($this->repository->adminMarkForm($id)));
    }

    public function mark($id)
    {
        if(!$this->repository->getWhereCount([$this->repository->getPk() => $id]))
            return app('json')->fail('数据不存在');
        $data = $this->request->params(['admin_mark']);
        $this->repository->update($id,$data);

        return app('json')->success('备注成功');
    }


    public function getAllList()
    {
        [$page,$limit] = $this->getPage();
        $where = $this->request->params(['refund_order_sn','status','refund_type','date','mer_id','order_sn','is_trader']);
        return app('json')->success($this->repository->getAllList($where, $page, $limit));
    }

    public function reList($id)
    {
        [$page,$limit] = $this->getPage();
        $where = ['reconciliation_id' => $id,'type' => 1];
        return app('json')->success($this->repository->reconList($where,$page,$limit));

    }

    public function switchStatus($id)
    {
        if(!$this->repository->getStatusExists($this->request->merId(),$id))
            return app('json')->fail('信息或状态错误');
        $refund = $this->repository->gStatusExists($this->request->merId(),$id);

        //$status = ($this->request->param('status') == 1) ? 1 : -1;
        $status = $this->request->post('status');
        $param = $this->request->post();
        if($status == 3){
            //$data = $this->request->params(['mer_delivery_user','mer_delivery_address','phone']);
            $data['status'] = 3;
            $data['refund_voucher'] = isset($param['refund_voucher']) ? $param['refund_voucher'] : '';
            $this->repository->agree($id,$data,$this->request->adminId());
            $updStatus = [
                'status'    => -1,
                'refund_cause'  => $refund['refund_message'],
                'refund_time'   => date("Y-m-d H:i:s"),
                'refund_return' => "金额返回原账号",
                'refund_return_english' => 'The amount will be returned to the original account',
                'refund_return_spanish' => 'El importe se devuelve al número de cuenta original',
            ];
            app()->make(StoreOrderRepository::class)->editStatus($id, $updStatus);

        }else{
            $fail_message = $this->request->param('fail_message','');
            if($status == -1 && empty($fail_message))
                return app('json')->fail('未通过必须填写');
            $data['status'] = $status;
            $data['fail_message'] = $fail_message;
            $updStatus = [
                'refund_cause'  => $refund['refund_message'],
                'refund_audit_cause'  => $fail_message,
                'refund_time'   => date("Y-m-d H:i:s"),
            ];
            $this->repository->refuse($id,$data);
            app()->make(StoreOrderRepository::class)->editStatus($id, $updStatus);
        }
        return app('json')->success('审核成功');
    }

}
