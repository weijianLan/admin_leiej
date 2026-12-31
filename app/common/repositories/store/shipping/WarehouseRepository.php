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

namespace app\common\repositories\store\shipping;

use app\common\model\store\shipping\Warehouse;
use app\common\repositories\BaseRepository;
use app\common\dao\store\shipping\WarehouseDao as dao;
use app\common\repositories\store\MexicoAreaRepository;
use crmeb\services\CrmebServeServices;
use FormBuilder\Factory\Elm;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\Route;

/**
 * Class ExpressRepository
 * @package app\common\repositories\store\shipping
 * @day 2020/6/13
 * @mixin dao
 */
class WarehouseRepository extends BaseRepository
{

    /**
     * ExpressRepository constructor.
     * @param dao $dao
     */
    public function __construct(dao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * @param int $value
     * @return bool
     * @author Blue
     * @day  2023/8/10
     */
    public function fieldExists(int $value)
    {
        return $this->dao->merFieldExists($this->dao->getPk(),$value);
    }

    /**
     * @param array $where
     * @param int $page
     * @param int $limit
     * @return array
     * @author Blue
     * @day  2023/8/10
     */
    public function search(array $where,int $page, int $limit)
    {
        $query = $this->dao->search($where);
        $count = $query->count();
        $list = $query->page($page, $limit)
            ->field('*')->select();
        return compact('count', 'list');
    }

    /**
     * @param int $merId
     * @param int|null $id
     * @param array $formData
     * @return \FormBuilder\Form
     * @throws \FormBuilder\Exception\FormBuilderException
     * @author Blue
     * @day  2023/8/10
     */
    public function form(int $merId, ?int $id = null, array $formData = [])
    {
        $form = Elm::createForm(is_null($id) ? Route::buildUrl('systemWarehouseCreate')->build() : Route::buildUrl('systemWarehouseUpdate', ['id' => $id])->build());
        $form->setRule([
            Elm::input('name', '仓库名称')->required(),
            Elm::input('post_code', '邮编')->required(),
            Elm::input('mobile', '手机')->required(),
            Elm::input('phone', '电话')->required(),
            Elm::input('country_code', '国家')->required(),
            Elm::input('prov', '洲')->required(),
            Elm::input('city', '市')->required(),
            Elm::input('area', '区')->required(),
            Elm::input('address', '详细地址')->required(),
            Elm::switches('sort', '是否默认', 0)->activeValue(1)->inactiveValue(0)->inactiveText('否')->activeText('是'),
        ]);

        return $form->setTitle(is_null($id) ? '添加仓库地址' : '编辑仓库地址')->formData($formData);
    }

    /**
     * @param int|null $merId
     * @param $id
     * @return \FormBuilder\Form
     * @throws \FormBuilder\Exception\FormBuilderException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     * @author Blue
     * @day  2023/8/10
     */
    public function updateForm(?int$merId,$id)
    {
        return $this->form($merId, $id, $this->dao->get($id, $merId)->toArray());
    }

    /**
     * @param $id
     * @param $data
     * @return int
     * @throws \think\db\exception\DbException
     * @author Blue
     * @day  2023/8/10
     */
    public function switchStatus($id,$data)
    {
        return $this->dao->update($id,$data);
    }

    public function sortUpd(){
        return Warehouse::where(['sort'=>1])->update(['sort'=>0]);
    }

    public function options()
    {
        return $this->dao->selectWhere([], 'id,name,post_code,mobile,phone,country_code,prov,city,area,address,sort')->toArray();
    }

    public function findWhere($where){
        return $this->dao->where($where)->find();
    }

}
