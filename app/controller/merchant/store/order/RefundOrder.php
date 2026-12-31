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

namespace app\controller\merchant\store\order;

use app\common\repositories\store\ExcelRepository;
use app\common\repositories\store\order\MerchantReconciliationRepository;
use app\common\repositories\store\order\StoreOrderRepository;
use app\common\repositories\store\order\StoreRefundStatusRepository;
use think\App;
use crmeb\basic\BaseController;
use app\common\repositories\store\order\StoreRefundOrderRepository as repository;

class RefundOrder extends BaseController
{
    /**
     * @var repository
     */
    protected $repository;


    /**
     * Order constructor.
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
     * @author Qinii
     * @day 2020-06-12
     */
    public function lst()
    {
        list($page,$limit) = $this->getPage();
        $where = $this->request->params(['refund_order_sn','status','refund_type','date','order_sn','id','delivery_id']);
        $where['mer_id'] = $this->request->merId();
        return app('json')->success($this->repository->getList($where,$page,$limit));
    }

    /**
     * @param $id
     * @return mixed
     * @author Qinii
     * @day 2020-06-12
     */
    public function detail($id)
    {
        if(!$this->repository->getExistsById($this->request->merId(),$id))
            return app('json')->fail(lang('Data_does_not_exist'));
        return app('json')->success($this->repository->getOne($id));
    }

    /**
     * @param $id
     * @return mixed
     * @author Qinii
     * @day 2020-06-12
     */
    public function switchStatus($id)
    {
        $refund = $this->repository->get($id);
        if (!$refund
            || (int)$refund->mer_id !== (int)$this->request->merId()
            || (int)$refund->status !== 0
        ) {
            return app('json')->fail(lang('The_message_or_status_is_incorrect'));
        }
        $status = ($this->request->param('status') == 1) ? 1 : -1;
        $param = $this->request->param(['mer_delivery_user','mer_delivery_address','phone']);
        if($status == 1){
            if($refund->refund_type == 1) $status = 4;
            $this->repository->updRefundStatus($id,$status,$param);
            $order = app()->make(StoreOrderRepository::class)->getOrderOne($refund['order_id']);
            app()->make(StoreOrderRepository::class)->editStatus($refund['order_id'], ['status'=>14,'refund_before_status'=>$order->status]);
        }else{
            $fail_message = $this->request->param('fail_message','');
            if($status == -1 && empty($fail_message))
                return app('json')->fail('未通过必须填写');
            $data['status'] = $status;
            $data['fail_message'] = $fail_message;
            $this->repository->refuse($id,$data);
            app()->make(StoreOrderRepository::class)->editStatus($id, ['refund_audit_cause'=>$fail_message]);
        }
        return app('json')->success('审核成功');
        /*
//        if(!$this->repository->getStatusExists($this->request->merId(),$id))
//            return app('json')->fail(lang('The_message_or_status_is_incorrect'));

        $status = ($this->request->param('status') == 1) ? 1 : -1;
        if($status == 1){
            $data = $this->request->params(['mer_delivery_user','mer_delivery_address','phone']);
            $data['status'] = 3;
            $this->repository->agree($id,$data,$this->request->adminId());
        }else{
            $fail_message = $this->request->param('fail_message','');
            if($status == -1 && empty($fail_message))
                return app('json')->fail('未通过必须填写');
            $data['status'] = $status;
            $data['fail_message'] = $fail_message;
            $this->repository->refuse($id,$data);
        }
        return app('json')->success('审核成功');
        */
    }

    /**
     * 商家审核
     * @param $id
     * @return mixed
     * @author Blue
     * @day  2022/9/16
     */
    public function refundStatus($id)
    {
        if(!$this->repository->getStatusExists($this->request->merId(),$id))
            return app('json')->fail(lang('The_message_or_status_is_incorrect'));
        $status = ($this->request->param('status') == 1) ? 1 : -1;
        if($status == 1){
            $this->repository->updRefundStatus($id,4);
        }else{
            $fail_message = $this->request->param('fail_message','');
            if($status == -1 && empty($fail_message))
                return app('json')->fail('未通过必须填写');
            $data['status'] = $status;
            $data['fail_message'] = $fail_message;
            $this->repository->refuse($id,$data);
        }
        return app('json')->success('审核成功');
    }

    /**
     * TODO 收货后确定退款
     * @param $id
     * @return mixed
     * @author Qinii
     * @day 2020-06-12
     */
    public function refundPrice($id)
    {
        if(!$this->repository->getRefundPriceExists($this->request->merId(),$id))
            return app('json')->fail(lang('The_message_or_status_is_incorrect'));
        $delivery_img = $this->request->param('delivery_img','');
        $refund_case = $this->request->param('refund_case','');
        $final_audit = $this->request->param('final_audit',0);
        $this->repository->adminRefund($id,$this->request->adminId(),$delivery_img,$refund_case,$final_audit);
        return app('json')->success('退款成功');
    }

    public function deliveryStatus($id)
    {
        if(!$this->repository->getRefundDeliveryExists($this->request->merId(),$id))
            return app('json')->fail(lang('The_message_or_status_is_incorrect'));
        $status = $this->request->param('status',4);
        $data['final_case'] = $this->request->param('final_case');
        $data['final_img'] = $this->request->param('final_img');
        $this->repository->updRefundStatus($id,$status,$data);
        return app('json')->success('审核成功');
    }

    /**
     * TODO
     * @param $id
     * @return mixed
     * @author Qinii
     * @day 2020-06-12
     */
    public function switchStatusForm($id)
    {
        if(!$this->repository->getStatusExists($this->request->merId(),$id))
            return app('json')->fail(lang('The_message_or_status_is_incorrect'));
        return app('json')->success(formToData($this->repository->statusForm($id,$this->request->merId())));
    }

    /**
     * TODO
     * @param $id
     * @return mixed
     * @author Qinii
     * @day 2020-06-18
     */
    public function delete($id)
    {
        if(!$this->repository->getUserDelExists($this->request->merId(),$id))
            return app('json')->fail(lang('The_message_or_status_is_incorrect'));
        $this->repository->update($id,['is_system_del' => 1]);
        return app('json')->success(lang('successfully_delete'));
    }

    /**
     * TODO
     * @param $id
     * @return mixed
     * @author Qinii
     * @day 2020-06-18
     */
    public function markForm($id)
    {
        if(!$this->repository->getExistsById($this->request->merId(),$id))
            return app('json')->fail(lang('Data_does_not_exist'));
        return app('json')->success(formToData($this->repository->markForm($id)));
    }

    /**
     * TODO
     * @param $id
     * @return mixed
     * @author Qinii
     * @day 2020-06-18
     */
    public function mark($id)
    {
        if(!$this->repository->getExistsById($this->request->merId(),$id))
            return app('json')->fail(lang('Data_does_not_exist'));
        $this->repository->update($id,['mer_mark' => $this->request->param('mer_mark','')]);

        return app('json')->success(lang('Note_success'));
    }

    public function log($id)
    {
        list($page,$limit) = $this->getPage();
        $make = app()->make(StoreRefundStatusRepository::class);
        return app('json')->success($make->search($id,$page,$limit));
    }

    public function reList($id)
    {
        [$page,$limit] = $this->getPage();
        $make = app()->make(MerchantReconciliationRepository::class);
        if(!$make->getWhereCount(['mer_id' => $this->request->merId(),'reconciliation_id' => $id]))
            return app('json')->fail(lang('Data_does_not_exist'));
        $where = ['reconciliation_id' => $id,'type' => 1];
        return app('json')->success($this->repository->reconList($where,$page,$limit));
    }

    /**
     * TODO 快递查询
     * @param $id
     * @return mixed
     * @author Qinii
     * @day 2020-06-25
     */
    public function express($id)
    {
//        if(!$this->repository->getWhereCount(['refund_order_id' => $id,'status' =>2]))
//            return app('json')->fail('订单信息或状态错误');
        return app('json')->success($this->repository->express($id));
    }

    public function createExcel()
    {
        $where = $this->request->params(['refund_order_sn','status','refund_type','date','order_sn','id']);
        $where['mer_id'] = $this->request->merId();
        app()->make(ExcelRepository::class)->create($where,$this->request->adminId(),'refundOrder',$this->request->merId());
        return app('json')->success('开始生成导出文件');
    }
}
