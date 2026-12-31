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
use app\common\repositories\user\UserRelationRepository as repository;
use think\App;

class UserRelation extends BaseController
{
    /**
     * @var repository
     */
    protected $repository;

    /**
     * UserRelation constructor.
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
     */
    public function create()
    {
        $params = $this->request->params(['type_id', 'type']);
        $params['uid'] = $this->request->uid();
        if (!$params['type_id'])
            return app('json')->fail(lang('parameter_error'));
        if (!in_array($params['type'], [0,1,2,3,4,10]))
            return app('json')->fail(lang('parameter_error'));
        if (!$this->repository->fieldExists($params))
            return app('json')->fail(lang('Data_does_not_exist'));
        if ($this->repository->getUserRelation($params,$this->request->uid()))
            return app('json')->fail(lang('You_ve_looked_at_it'));
        $params['uid'] = $this->request->uid();
        $this->repository->create($params);
        return app('json')->success(lang('Focus_on_success'));
    }

    /**
     * @return mixed
     * @author Qinii
     */
    public function productList()
    {
        [$page, $limit] = $this->getPage();
        $where = ['uid'=>$this->request->uid(),'type'=>1];
        return app('json')->success($this->repository->search($where, $page,$limit));
    }

    /**
     * @return mixed
     * @author Qinii
     */
    public function merchantList()
    {
        [$page, $limit] = $this->getPage();
        $where = ['uid'=>$this->request->uid(),'type'=>10];
        return app('json')->success($this->repository->search($where, $page,$limit));
    }

    /**
     * TODO 收藏列表的删除
     * @return \think\response\Json
     * @author Qinii
     * @day 7/12/21
     */
    public function lstDelete()
    {
        $params = $this->request->params(['type_id','type']);
        $params['uid'] = $this->request->uid();
        if(!$this->repository->getWhere($params))
            return app('json')->fail(lang('Information_doesn_t_exist'));
        $this->repository->destory($params,1);
        return app('json')->success(lang('Cancelled_collection'));
    }

    /**
     * TODO 商品详情中的取消收藏
     * @return \think\response\Json
     * @author Qinii
     * @day 7/12/21
     */
    public function delete()
    {
        $params = $this->request->params(['type_id','type']);
        if (!$this->repository->getUserRelation($params,$this->request->uid()))
            return app('json')->fail(lang('Information_doesn_t_exist'));
        $this->repository->destory($params);
        return app('json')->success(lang('Cancelled_collection'));
    }

    /**
     * @return mixed
     * @author Qinii
     */
    public function batchCreate()
    {
        $params = $this->request->params(['type_id','type']);
        if(!count($params['type_id']) ||  !in_array($params['type'], [1,10]))
            return app('json')->fail(lang('Please_select_goods'));
        $this->repository->batchCreate($this->request->uid(),$params);
        return app('json')->success(lang('Collection_of_success'));
    }
}
