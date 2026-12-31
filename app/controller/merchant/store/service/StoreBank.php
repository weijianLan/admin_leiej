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


namespace app\controller\merchant\store\service;


use crmeb\basic\BaseController;
use app\common\repositories\store\service\StoreBankRepository;
use app\validate\merchant\StoreBankValidate;
use FormBuilder\Exception\FormBuilderException;
use think\App;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;

/**
 * Class StoreService
 * @package app\controller\merchant\store\service
 * @author xaboy
 * @day 2020/5/29
 */
class StoreBank extends BaseController
{
    /**
     * @var StoreBankRepository
     */
    protected $repository;


    /**
     * StoreService constructor.
     * @param App $app
     * @param StoreBankRepository $repository
     */
    public function __construct(App $app, StoreBankRepository $repository)
    {
        parent::__construct($app);
        $this->repository = $repository;
    }

    /**
     * @return mixed
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author xaboy
     * @day 2020/5/29
     */
    public function lst()
    {
        [$page, $limit] = $this->getPage();
        $where['mer_id'] = $this->request->merId();
        return app('json')->success($this->repository->getList($where, $page, $limit));
    }

    /**
     * @return mixed
     * @throws FormBuilderException
     * @author xaboy
     * @day 2020/5/29
     */
    public function createForm()
    {
        return app('json')->success(formToData($this->repository->form()));
    }

    /**
     * @param StoreBankValidate $validate
     * @return mixed
     * @author xaboy
     * @day 2020/5/29
     */
    public function create(StoreBankValidate $validate)
    {
        $data = $this->checkParams($validate);
        $data['mer_id'] = $this->request->merId();
        $this->repository->create($data);
        return app('json')->success(lang('successfully_added'));
    }

    /**
     * @param StoreBankValidate $validate
     * @return array
     * @author xaboy
     * @day 2020/5/29
     */
    public function checkParams(StoreBankValidate $validate)
    {
        $data = $this->request->params(['account_type', 'account_name', 'account_number', 'bank_name', 'is_default']);
        $validate->check($data);
        return $data;
    }

    /**
     * @param $id
     * @return mixed
     * @throws FormBuilderException
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author xaboy
     * @day 2020/5/29
     */
    public function updateForm($id)
    {
        if (!$this->repository->merExists($this->request->merId(), $id))
            return app('json')->fail(lang('Data_does_not_exist'));
        return app('json')->success(formToData($this->repository->updateForm($id)));
    }

    /**
     * @param $id
     * @param StoreBankValidate $validate
     * @return mixed
     * @throws DbException
     * @author xaboy
     * @day 2020/5/29
     */
    public function update($id, StoreBankValidate $validate)
    {
        $data = $this->checkParams($validate);
        if (!$this->repository->merExists($merId = $this->request->merId(), $id))
            return app('json')->fail(lang('Data_does_not_exist'));
        if ($data['is_default'] == 1) $this->repository->changeDefault($this->request->merId());
        $this->repository->update($id, $data);
        return app('json')->success(lang('modify_successfully'));
    }


    /**
     * @param int $id
     * @return mixed
     * @throws DbException
     * @author xaboy
     * @day 2020/5/29
     */
    public function changeStatus($id)
    {
        $is_default = $this->request->param('is_default');
        if (!$this->repository->merExists($this->request->merId(), $id))
            return app('json')->fail(lang('Data_does_not_exist'));
        if ($is_default == 1) $this->repository->changeDefault($this->request->merId());
        $this->repository->update($id, ['mer_id'=>$this->request->merId(),'is_default' => $is_default]);
        return app('json')->success(lang('modify_successfully'));
    }

    /**
     * @param $id
     * @return mixed
     * @throws DbException
     * @author xaboy
     * @day 2020/5/29
     */
    public function delete($id)
    {
        if (!$this->repository->merExists($this->request->merId(), $id))
            return app('json')->fail(lang('Data_does_not_exist'));
        $this->repository->delete($id);
        return app('json')->success(lang('successfully_delete'));
    }

}
