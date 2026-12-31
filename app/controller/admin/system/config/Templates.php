<?php


namespace app\controller\admin\system\config;
use app\common\repositories\system\config\SystemUnitsRepository;
use crmeb\basic\BaseController;
use FormBuilder\Exception\FormBuilderException;
use think\App;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use app\validate\admin\ConfigUintValidate;
class Templates extends BaseController
{
    /**
     * @var SystemUnitsRepository
     */
    private $repository;

    /**
     * ConfigValue constructor.
     * @param App $app
     * @param SystemUnitsRepository $repository
     */
    public function __construct(App $app, SystemUnitsRepository $repository)
    {
        parent::__construct($app);
        $this->repository = $repository;
    }

    /**
     * @return mixed
     * @throws FormBuilderException
     * @author xaboy
     * @day 2020-03-31
     */
    public function createTable()
    {
        $form = $this->repository->form();
        return app('json')->success(formToData($form));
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


    public function create(ConfigUintValidate $configUintValidate)
    {
        $data = $this->request->params(['name','name_english','name_spanish']);
        $configUintValidate->check($data);
        $this->repository->creteUnits($data);
        return app('json')->success('添加成功');
    }

    public function update($id,ConfigUintValidate $configUintValidate)
    {
        $data = $this->request->params(['name','name_english','name_spanish']);
        $configUintValidate->check($data);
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
}
