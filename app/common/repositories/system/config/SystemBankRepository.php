<?php


namespace app\common\repositories\system\config;


use app\common\dao\system\config\SystemBankDao;
use app\common\repositories\BaseRepository;
use FormBuilder\Exception\FormBuilderException;
use FormBuilder\Factory\Elm;
use FormBuilder\Form;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\exception\ValidateException;
use think\facade\Route;

class SystemBankRepository extends BaseRepository
{
    /**
     * MerchantRepository constructor.
     * @param SystemBankDao $dao
     */
    public function __construct(SystemBankDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * @param int|null $id
     * @param array $formData
     * @return Form
     * @throws FormBuilderException
     * @author xaboy
     * @day 2020-04-20
     */
    public function form(?int $id = null, array $formData = [])
    {
        $form = Elm::createForm(!$id ? Route::buildUrl('configBankCreate')->build() : Route::buildUrl('configBankUpdate', ['id' => $id])->build());
        $form->setRule([
            Elm::input('bank_name', '银行')->required(),
            //Elm::input('bank_address', '开户银行地址')->required(),
            Elm::input('username', '账号')->required(),
            Elm::input('user_address', '账号关键码')->required(),
            Elm::input('swift_code', '收款商户姓名')->required(),
            Elm::radio('is_show', '是否显示',1)->setOptions([
                ['value' => 1,'label' => '显示'],
                ['value' => 0,'label' => '不显示'],
            ])
        ]);

        return $form->setTitle(is_null($id) ? '添加银行信息' : '编辑银行信息')->formData($formData);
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
    public function creteBank(array $data)
    {
        if ($this->fieldExists('bank_name', $data['bank_name']))
            throw new ValidateException('银行名称已存在');
        $units = $this->dao->create($data);
        return $units;
    }


    public function meExists($id)
    {
        return $this->dao->fieldExists($this->dao->getPk(), $id);
    }

}
