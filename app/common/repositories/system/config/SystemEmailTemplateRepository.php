<?php


namespace app\common\repositories\system\config;


use app\common\dao\system\config\SystemEmailTemplateDao;
use app\common\repositories\BaseRepository;
use FormBuilder\Exception\FormBuilderException;
use FormBuilder\Factory\Elm;
use FormBuilder\Form;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\exception\ValidateException;
use think\facade\Route;

class SystemEmailTemplateRepository extends BaseRepository
{
    /**
     * MerchantRepository constructor.
     * @param SystemEmailTemplateDao $dao
     */
    public function __construct(SystemEmailTemplateDao $dao)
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

        $form = Elm::createForm(is_null($id) ? Route::buildUrl('configEmailTemplateCreate')->build() : Route::buildUrl('configEmailTemplateUpdate', ['id' => $id])->build());
        $form->setRule([
            Elm::input('template_id', '模板ID')->required(),
            Elm::input('title', '模板标题')->required(),
            Elm::input('title_english', '模板标题(英文)')->required(),
            Elm::input('title_spanish', '标题(西班牙语)')->required(),
            Elm::text('content', '模板内容')->required(),
            Elm::text('content_english', '内容(英文)')->required(),
            Elm::text('content_spanish', '内容(西班牙语)')->required(),
            Elm::switches('status', '状态', 1)->activeValue(1)->inactiveValue(0)->inactiveText('禁用')->activeText('正常'),
        ]);

        return $form->setTitle(is_null($id) ? '添加邮件模板' : '编辑邮件模板')->formData($formData);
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
        if ($this->fieldExists('title', $data['title']))
            throw new ValidateException('模板ID已存在');
        $EmailTemplate = $this->dao->create($data);
        return $EmailTemplate;
    }

    public function tempget($template_id)
    {
        $query = $this->dao->search([])->where('template_id',$template_id);
        return $query->find();
    }

}
