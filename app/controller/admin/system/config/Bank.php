<?php


namespace app\controller\admin\system\config;

use app\common\repositories\system\config\SystemBankRepository;
use app\validate\admin\ConfigBankValidate;
use crmeb\basic\BaseController;
use FormBuilder\Exception\FormBuilderException;
use think\App;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;

class Bank extends BaseController
{
    /**
     * @var SystemBankRepository
     */
    private $repository;

    /**
     * ConfigValue constructor.
     * @param App $app
     * @param SystemBankRepository $repository
     */
    public function __construct(App $app, SystemBankRepository $repository)
    {
        parent::__construct($app);
        $this->repository = $repository;
    }

    /**
     * @return mixed
     * @throws FormBuilderException
     * @author xaboy
     * @day 2020-04-15
     */
    public function createTable()
    {
        return app('json')->success(formToData($this->repository->form(0)));
    }


    /**
     * @param int $id
     * @return mixed
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @throws FormBuilderException
     * @author xaboy
     * @day 2020-03-31
     */
    public function updateTable($id)
    {
        if (!$this->repository->exists($id)) app('json')->fail('数据不存在');
        $form = $this->repository->updateForm($id);
        return app('json')->success(formToData($form));
    }

    public function lst()
    {
        $where = $this->request->params(['is_show']);
        [$page,$limit] = $this->getPage();
        $lst = $this->repository->lst($where,$page,$limit);
        return app('json')->success($lst);
    }

    public function all()
    {
        $where = $this->request->params(['is_show']);
        $all = $this->repository->all($where);
        return app('json')->success($all);
    }


    public function create(ConfigBankValidate $configBankValidate)
    {
        $data = $this->request->params(['bank_name','username','user_address','swift_code','is_show']);

        $configBankValidate->check($data);
        $this->repository->creteBank($data);
        return app('json')->success('添加成功');
    }

    public function update($id,ConfigBankValidate $configBankValidate)
    {
        $data = $this->request->params(['bank_name','username','user_address','swift_code','is_show']);
        $configBankValidate->check($data);
        $this->repository->update($id,$data);
        return app('json')->success('编辑成功');

    }

    public function delete($id)
    {
        if (!$this->repository->get(intval($id)))
            return app('json')->fail('数据不存在');
        $this->repository->delete($id);
        return app('json')->success('删除成功');
    }

    /**
     * @Author:wzz
     * @Date: 2022/5/16
     * @param int $id
     * @return mixed
     */
    public function switchStatus($id)
    {
        $is_show = $this->request->param('is_show', 0) == 1 ? 1 : 0;
        if (!$this->repository->meExists($id))
            return app('json')->fail('数据不存在');

        $this->repository->update($id, ['is_show' => $is_show]);
        return app('json')->success('修改成功');
    }
}
