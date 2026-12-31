<?php


namespace app\common\repositories\system\config;


use app\common\dao\system\config\SystemEmailNoticeDao;
use app\common\repositories\BaseRepository;
use FormBuilder\Exception\FormBuilderException;
use FormBuilder\Factory\Elm;
use FormBuilder\Form;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\exception\ValidateException;
use think\facade\Route;

class SystemEmailNoticeRepository extends BaseRepository
{
    /**
     * MerchantRepository constructor.
     * @param SystemEmailNoticeDao $dao
     */
    public function __construct(SystemEmailNoticeDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * @param int|null $id
     * @param array $formData
     * @return Form
     * @throws FormBuilderException
     * @author blue
     * @day 2022-06-16
     */
    public function form(?int $id = null, array $formData = []): Form
    {

        $form = Elm::createForm(is_null($id) ? Route::buildUrl('configEmailNoticeCreate')->build() : Route::buildUrl('configEmailNoticeUpdate', ['id' => $id])->build());
        $form->setRule([
            Elm::input('name', '名称')->required(),
            Elm::input('email', '邮箱')->required(),
            Elm::switches('status', '状态', 1)->activeValue(1)->inactiveValue(0)->inactiveText('禁用')->activeText('正常'),
        ]);

        return $form->setTitle(is_null($id) ? '添加通知邮箱' : '编辑通知邮箱')->formData($formData);
    }

    /**
     * @param int $id
     * @return Form
     * @throws DataNotFoundException
     * @throws DbException
     * @throws FormBuilderException
     * @throws ModelNotFoundException
     * @author blue
     * @day 2022-06-16
     */
    public function updateForm(int $id)
    {
        return $this->form($id, $this->dao->get($id)->toArray());
    }


    public function lst(array $where, int $page, int $limit)
    {
        $query = $this->dao->search($where);
        $count = $query->count();
        $list = $query->select();
        return compact('count', 'list');
    }

    public function all(array $where)
    {
        $query = $this->dao->search($where);
        $list = $query->select();
        return $list;
    }

    /**
     * @param array $data
     * @author blue
     * @day 2022-06-16
     */
    public function creteEmailTemplate(array $data)
    {
        $EmailTemplate = $this->dao->create($data);
        return $EmailTemplate;
    }

    public function tempget($id)
    {
        $query = $this->dao->search()->where('id',$id);
        return $query->find();
    }

}
