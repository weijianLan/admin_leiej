<?php


namespace app\common\repositories\system\config;


use app\common\dao\system\config\SystemUnitsDao;
use app\common\repositories\BaseRepository;
use FormBuilder\Exception\FormBuilderException;
use FormBuilder\Factory\Elm;
use FormBuilder\Form;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\exception\ValidateException;
use think\facade\Route;

class SystemUnitsRepository extends BaseRepository
{
    /**
     * MerchantRepository constructor.
     * @param SystemUnitsDao $dao
     */
    public function __construct(SystemUnitsDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * @param int|null $id
     * @param array $formData
     * @return Form
     * @throws FormBuilderException
     * @author xaboy
     * @day 2020-03-31
     */
    public function form(?int $id = null, array $formData = []): Form
    {

        $form = Elm::createForm(is_null($id) ? Route::buildUrl('configUnitsCreate')->build() : Route::buildUrl('configUnitsUpdate', ['id' => $id])->build());
        $form->setRule([
            Elm::input('name', '单位名称')->required(),
            Elm::input('name_english', '单位名称(英文)')->required(),
            Elm::input('name_spanish', '单位名称(西班牙语)')->required(),
        ]);

        return $form->setTitle(is_null($id) ? '添加单位' : '编辑单位')->formData($formData);
    }

    /**
     * @param int $id
     * @return Form
     * @throws DataNotFoundException
     * @throws DbException
     * @throws FormBuilderException
     * @throws ModelNotFoundException
     * @author xaboy
     * @day 2020-03-31
     */
    public function updateForm(int $id)
    {
        return $this->form($id, $this->dao->get($id)->toArray());
    }


    public function lst(array $where, int $page, int $limit)
    {
        $query = $this->dao->search($where);
        $count = $query->count();
        $list = $query->page($page, $limit)->select();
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
     * @author xaboy
     * @day 2020-04-17
     */
    public function creteUnits(array $data)
    {
        if ($this->fieldExists('name', $data['name']))
            throw new ValidateException('单位名称已存在');
        $units = $this->dao->create($data);
        return $units;
    }


}
