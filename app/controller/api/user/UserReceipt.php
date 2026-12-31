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

use app\common\repositories\store\order\StoreOrderReceiptRepository;
use think\App;
use crmeb\basic\BaseController;
use app\common\repositories\user\UserReceiptRepository;
use app\validate\api\UserReceiptValidate;

class UserReceipt extends BaseController
{
    /**
     * @var UserReceiptRepository
     */
    protected $repository;

    /**
     * UserReceipt constructor.
     * @param App $app
     * @param UserReceiptRepository $repository
     */
    public function __construct(App $app, UserReceiptRepository $repository)
    {
        parent::__construct($app);
        $this->repository = $repository;
    }

    public function create(UserReceiptValidate $validate)
    {
        $data = $this->checkParams($validate);
        $data['uid'] = $this->request->uid();
        if($data['is_default'] == 1) $this->repository->clearDefault($this->request->uid());
        $this->repository->create($data);
        return app('json')->success(lang('successfully_added'));
    }

    public function lst()
    {
        $where = $this->request->params(['receipt_title_type','receipt_type','is_default']);
        $where['uid'] = $this->request->uid();
        return app('json')->success($this->repository->getList($where));
    }

    public function order(StoreOrderReceiptRepository $repository)
    {
        [$page, $limit] = $this->getPage();
        $data = $repository->getList(['uid' => $this->request->uid(),'order_type'=>8], $page, $limit);
        $data['list']->append(['storeOrder.orderProduct']);
        return app('json')->success($data);
    }

    public function orderDetail($id, StoreOrderReceiptRepository $repository)
    {
        $receipt = $repository->getWhere(['order_receipt_id' => $id, 'uid' => $this->request->uid()],'*',[
            'storeOrder.orderProduct',
            'merchant' => function($query) {
                $query->field('mer_id,service_phone')->append(['services_type']);
            }
        ]);
        if (!$receipt) return app('json')->fail(lang('Incorrect_invoice_information'));
        return app('json')->success($receipt);
    }

    public function isDefault($id)
    {
        $res = $this->repository->uidExists($id,$this->request->uid());
        if(!$res) return app('json')->fail(lang('information_error'));
        $this->repository->isDefault($id,$this->request->uid());
        return app('json')->success(lang('modify_successfully'));
    }

    public function update($id,UserReceiptValidate $validate)
    {
        $data = $this->checkParams($validate);
        if(!$this->repository->uidExists($id,$this->request->uid())) return app('json')->fail(lang('information_error'));
        if($data['is_default'] == 1) $this->repository->clearDefault($this->request->uid());
        $this->repository->update($id,$data);
        return app('json')->success(lang('Edit_success'));
    }

    public function detail($id)
    {
        $where = [
            'uid' => $this->request->uid(),
            'user_receipt_id' => $id
        ];
        return app('json')->success($this->repository->detail($where));

    }

    public function delete($id)
    {
        if(!$this->repository->uidExists($id,$this->request->uid())) return app('json')->fail(lang('information_error'));
        $res = $this->repository->getIsDefault($this->request->uid());
        if($res['user_receipt_id'] == $id)  return app('json')->fail(lang('The_default_item_cannot_be_deleted'));
        $this->repository->delete($id);
        return app('json')->success(lang('successfully_delete'));
    }

    public function checkParams(UserReceiptValidate $validate)
    {
        $data = $this->request->params(['receipt_type','receipt_title','receipt_title_type','duty_paragraph','email','bank_name','bank_code','address','tel','is_default']);
        $validate->check($data);
        return $data;
    }
}
