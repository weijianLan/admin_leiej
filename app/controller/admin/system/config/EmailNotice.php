<?php


namespace app\controller\admin\system\config;
use app\common\repositories\system\config\SystemEmailNoticeRepository;
use app\validate\admin\ConfigEmailNoticeValidate;
use crmeb\basic\BaseController;
use FormBuilder\Exception\FormBuilderException;
use think\App;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
class EmailNotice extends BaseController
{
    /**
     * @var SystemEmailNoticeRepository
     */
    private $repository;

    /**
     * ConfigValue constructor.
     * @param App $app
     * @param SystemEmailNoticeRepository $repository
     */
    public function __construct(App $app, SystemEmailNoticeRepository $repository)
    {
        parent::__construct($app);
        $this->repository = $repository;
    }


    public function createTable()
    {
        $form = $this->repository->form();
        return app('json')->success(formToData($form));
    }

    /**
     * @param $id
     * @return mixed
     */
    public function updateTable($id)
    {
        if (!$this->repository->exists($id)) app('json')->fail('数据不存在');
        $form = $this->repository->updateForm($id);
        return app('json')->success(formToData($form));
    }

    public function lst()
    {
        $where = $this->request->params(['status']);
        [$page,$limit] = $this->getPage();
        $lst = $this->repository->lst($where,$page,$limit);
        return app('json')->success($lst);
    }

    public function all()
    {
        $where = $this->request->params(['status']);
        $all = $this->repository->all($where);
        return app('json')->success($all);
    }


    public function create(ConfigEmailNoticeValidate $ConfigEmailNoticeValidate)
    {
        $data = $this->request->params(['name','email']);
        $ConfigEmailNoticeValidate->check($data);
        $this->repository->creteEmailTemplate($data);
        return app('json')->success('添加成功');
    }

    public function update($id,ConfigEmailNoticeValidate $ConfigEmailNoticeValidate)
    {
        $data = $this->request->params(['name','email']);
        $ConfigEmailNoticeValidate->check($data);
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
