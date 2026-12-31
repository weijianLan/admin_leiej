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


namespace app\common\repositories\store\service;


use app\common\dao\store\service\StoreBankDao;
use app\common\repositories\BaseRepository;
use FormBuilder\Exception\FormBuilderException;
use FormBuilder\Factory\Elm;
use FormBuilder\Form;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\facade\Route;

/**
 * Class StoreServiceRepository
 * @package app\common\repositories\store\service
 * @author xaboy
 * @day 2020/5/29
 * @mixin StoreBankDao
 */
class StoreBankRepository extends BaseRepository
{
    /**
     * StoreServiceRepository constructor.
     * @param StoreBankDao $dao
     */
    public function __construct(StoreBankDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * @param array $where
     * @param $page
     * @param $limit
     * @return array
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author xaboy
     * @day 2020/5/29
     */
    public function getList(array $where, $page, $limit)
    {
        $query = $this->dao->search($where);
        $count = $query->count();
        $list = $query->page($page, $limit)->select();
        return compact('count', 'list');
    }

    public function getAllList(array $where)
    {
        $query = $this->dao->search($where);
        return $query->select();
    }

    /**
     * @return Form
     * @throws FormBuilderException
     * @author xaboy
     * @day 2020/5/29
     */
    public function form()
    {
        return Elm::createForm(Route::buildUrl('merchantBankCreate')->build(), [
            Elm::select('account_type', lang('account_type'))->options(function () {
                $options = array_merge([['value' => 'PayPal', 'label' => 'PayPal'],['value' => 'payoneer', 'label' => '派安盈'],['value' => 'airwallex', 'label' => '空中云汇'],['value' => 'worldfirst', 'label' => '万里汇'],['value' => 'bank', 'label' => '银行卡']]);
                return $options;
            })->required(),
            Elm::input('account_name', lang('account_name'))->required()->placeholder(lang('please_enter').lang('account_name')),
            Elm::input('account_number', lang('account_number'))->required()->placeholder(lang('please_enter').lang('account_number')),
            Elm::input('bank_name', lang('bank_name'))->placeholder(lang('please_enter').lang('bank_name')),
            Elm::switches('is_default', lang('is_default'), 1)->activeValue(1)->inactiveValue(0)->inactiveText(lang('Closed'))->activeText(lang('Open')),
       ])->setTitle(lang('add_account'));
    }

    /**
     * @param $id
     * @return Form
     * @throws FormBuilderException
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author xaboy
     * @day 2020/5/29
     */
    public function updateForm($id)
    {
        $bank = $this->dao->get($id)->toArray();
        return $this->form()->formData($bank)->setTitle(lang('edit_form'))->setAction(Route::buildUrl('merchantBankUpdate', compact('id'))->build());
    }


    public function getBank($mer_id, array $where = [])
    {
        $where['mer_id'] = $mer_id;
        return $this->search($where)->select();
    }

    public function updIsDefault($mer_id){
        return $this->dao->where('mer_id',$mer_id)->update(['is_default'=>2]);
    }
}
