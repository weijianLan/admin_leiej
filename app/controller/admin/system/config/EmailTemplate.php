<?php


namespace app\controller\admin\system\config;
use app\common\repositories\system\config\SystemEmailTemplateRepository;
use crmeb\basic\BaseController;
use FormBuilder\Exception\FormBuilderException;
use think\App;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use app\validate\admin\ConfigEmailTemplateValidate;
class EmailTemplate extends BaseController
{
    /**
     * @var SystemEmailTemplateRepository
     */
    private $repository;

    /**
     * ConfigValue constructor.
     * @param App $app
     * @param SystemEmailTemplateRepository $repository
     */
    public function __construct(App $app, SystemEmailTemplateRepository $repository)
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


    public function create(ConfigEmailTemplateValidate $ConfigEmailTemplateValidate)
    {
        $data = $this->request->params(['template_id','title','title_english','title_spanish','content','content_english','content_spanish']);
        $ConfigEmailTemplateValidate->check($data);
        $this->repository->creteEmailTemplate($data);
        return app('json')->success('添加成功');
    }

    public function update($id,ConfigEmailTemplateValidate $ConfigEmailTemplateValidate)
    {
        $data = $this->request->params(['template_id','title','title_english','title_spanish','content','content_english','content_spanish']);
        $ConfigEmailTemplateValidate->check($data);
        $this->repository->update($id,$data);
        return app('json')->success('编辑成功');

    }
    public function detail($id){
        if (!$this->repository->get(intval($id)))
            return app('json')->fail('数据不存在');

        return app('json')->success($this->repository->get(intval($id)));
    }

    public function delete($id)
    {
        if (!$this->repository->get(intval($id)))
            return app('json')->fail('数据不存在');
        $this->repository->delete($id);
        return app('json')->success('删除成功');
    }
}
