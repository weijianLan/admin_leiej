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

use catcher\CatchResponse;
use think\App;
use crmeb\basic\BaseController;
use app\common\repositories\store\shipping\InfluencerFinancialRepository as repository;


class InfluencerFinancial extends BaseController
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
        $where = $this->request->params(['date']);
        return app('json')->success($this->repository->search($where, $page, $limit));
    }

    public function detail($id)
    {
        $info = $this->repository->get($id);
        $info['financial_account'] = json_decode($info['influencer_account'],true);
        $info['image'] = explode(',',$info['image']);
        return app('json')->success($info);
    }

    public function update($id)
    {
        $image = $this->request->param('image');
        if(empty($image)) return app('json')->fail('请上传凭证');
        $data['image'] = implode(',',$image);
        $data['financial_status'] = 1;
        if(!$this->repository->fieldExists('influencer_financial_id',$id))
            return app('json')->fail(lang('Data_does_not_exist'));
        $this->repository->updateTransfer($id,$data);
        return app('json')->success(lang('Edit_success'));
    }

    public function switchStatus($id)
    {
        $status = $this->request->param('status', 1);
        $refusal = $this->request->param('refusal', '');
        if(!$this->repository->fieldExists('influencer_financial_id',$id))
            return app('json')->fail(lang('Data_does_not_exist'));

        $this->repository->switchStatus($id, ['status' =>$status,'refusal'=>$refusal,'audit_time'=>date("Y-m-d H:i:s")]);
        return app('json')->success(lang('modify_successfully'));
    }
}
