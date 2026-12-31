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

namespace app\controller\admin\system\notice;

use app\common\repositories\system\config\ConfigClassifyRepository;
use app\common\repositories\system\config\ConfigRepository;
use app\common\repositories\system\config\ConfigValueRepository;
use app\validate\admin\SystemNoticeConfigValidate;
use crmeb\basic\BaseController;
use think\App;
use  app\common\repositories\system\notice\SystemNoticeConfigRepository;

class SystemNoticeConfig extends BaseController
{
    /**
     * @var CommunityTopicRepository
     */
    protected $repository;

    /**
     * User constructor.
     * @param App $app
     * @param  $repository
     */
    public function __construct(App $app, SystemNoticeConfigRepository $repository)
    {
        parent::__construct($app);
        $this->repository = $repository;
    }

    /**
     * @return mixed
     * @author Qinii
     */
    public function lst()
    {
        $where = $this->request->params(['keyword','type']);
        [$page, $limit] = $this->getPage();
        return app('json')->success($this->repository->getList($where, $page, $limit));
    }

    /**
     * TODO
     * @return \think\response\Json
     * @author Qinii
     * @day 10/26/21
     */
    public function createForm()
    {
        return app('json')->success(formToData($this->repository->form(null)));
    }

    public function create()
    {
        $data = $this->checkParams();
        $data['notice_key'] = trim($data['notice_key']);
        if ($this->repository->fieldExists('notice_key', $data['notice_key'],null))
            return app('json')->fail('通知键名称重复');
        $this->repository->create($data);
        return app('json')->success('添加成功');
    }

    public function updateForm($id)
    {
        if (!$this->repository->exists($id))
            return app('json')->fail('数据不存在');
        return app('json')->success(formToData($this->repository->form($id)));
    }

    public function update($id)
    {
        $data = $this->checkParams();
        if (!$this->repository->exists($id))
            return app('json')->fail('数据不存在');
        if ($this->repository->fieldExists('notice_key', $data['notice_key'],$id))
            return app('json')->fail('通知键名称重复');
        $this->repository->update($id,$data);

        return app('json')->success('编辑成功');
    }


    /**
     * @param $id
     * @return mixed
     * @author Qinii
     */
    public function delete($id)
    {
        if (!$this->repository->exists($id))
            return app('json')->fail('数据不存在');
        $this->repository->update($id,['is_del' => 1]);
        return app('json')->success('删除成功');
    }


    public function checkParams()
    {
        $data = $this->request->params(['notice_title','notice_key','notice_info','notice_sys','notice_wechat','notice_routine','notice_sms','type']);
        app()->make(SystemNoticeConfigValidate::class)->check($data);
        return $data;
    }

    public function getOptions()
    {
        return app('json')->success($this->repository->options());
    }

    public function switchStatus($id)
    {
        $status = $this->request->param('status', 0) == 1 ? 1 : 0;
        $key = $this->request->param('key','');

        if (!in_array($key,['notice_sys','notice_wechat','notice_routine','notice_sms']))
            return app('json')->fail('参数有误');
        if (!$this->repository->exists($id))
            return app('json')->fail('数据不存在');

        $this->repository->swithStatus($id,$key, $status);
        return app('json')->success('修改成功');
    }

    public function smsConfig()
    {
        $config = [
            'sms_fahuo_status',
            'sms_take_status',
            'sms_pay_status',
            'sms_revision_status',
            'sms_pay_false_status',
            'sms_refund_fail_status',
            'sms_refund_success_status',
            'sms_refund_confirm_status',
            'sms_admin_pay_status',
            'sms_admin_return_status',
            'sms_admin_take_status',
            'sms_admin_postage_status',
            'sms_pay_presell_status',
            'sms_broadcast_room_status',
            'sms_apply_mer_succ_status',
            'sms_apply_mer_fail_status',
            'sms_broadcast_room_fail',
            'procudt_increase_sms',
            'integral_sms',
            'applyments_sms',
        ];
        app()->make(ConfigClassifyRepository::class)->delete(41);
        app()->make(ConfigRepository::class)->search(['config_classify_id' => 41])->delete();
        app()->make(ConfigValueRepository::class)->clear($config,0);
    }

}
