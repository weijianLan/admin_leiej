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


namespace app\common\repositories\store;

use app\common\dao\store\StoreCategoryDao as dao;
use app\common\repositories\BaseRepository;
use FormBuilder\Exception\FormBuilderException;
use FormBuilder\Factory\Elm;
use FormBuilder\Form;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\facade\Route;
use crmeb\traits\CategoresRepository;


class StoreCategoryRepository extends BaseRepository
{

    use CategoresRepository;

    public function __construct(dao $dao)
    {
        $this->dao = $dao;

    }

    /**
     * @param int $merId
     * @param int|null $id
     * @param array $formData
     * @return Form
     * @throws FormBuilderException
     * @author xaboy
     * @day 2020-04-20
     */
    public function form(int $merId, ?int $id = null, array $formData = [])
    {
        if ($merId) {
            $form = Elm::createForm(is_null($id) ? Route::buildUrl('merchantStoreCategoryCreate')->build() : Route::buildUrl('merchantStoreCategoryUpdate', ['id' => $id])->build());
        } else {
            $form = Elm::createForm(is_null($id) ? Route::buildUrl('systemStoreCategoryCreate')->build() : Route::buildUrl('systemStoreCategoryUpdate', ['id' => $id])->build());
        }
        $form->setRule([
            Elm::cascader('pid', lang('The_superior_classification'))->options(function () use ($id, $merId) {
                $lang = in_array(input('lang'), ['english', 'spanish']) ? input('lang') : 'chinese';
                $menus = $this->dao->getAllOptions($merId,1,$this->dao->getMaxLevel()-1,$lang);
                if ($id && isset($menus[$id])) unset($menus[$id]);
                $menus = formatCascaderData($menus, 'cate_name');
                array_unshift($menus, ['label' => lang('Top_level_classification'), 'value' => 0]);
                return $menus;
            })->props(['props' => ['checkStrictly' => true, 'emitPath' => false]])->filterable(true)->appendValidate(Elm::validateInt()->required()->message(lang('Please_select_a_higher-level_category')))->placeholder(lang('The_superior_classification')),
            Elm::input('cate_name', lang('systematic_name'))->required()->placeholder(lang('systematic_name')),
            Elm::input('cate_name_english', lang('systematic_name_en'))->required()->placeholder(lang('systematic_name_en')),
            Elm::input('cate_name_spanish', lang('systematic_name_sp'))->required()->placeholder(lang('systematic_name_sp')),
            Elm::frameImage('pic', lang('Image_classification'), '/' . config('admin.' . ($merId ? 'merchant' : 'admin') . '_prefix') . '/setting/uploadPicture?field=pic&type=1')->width('896px')->height('480px')->props(['footer' => false])->modal(['modal' => false, 'custom-class' => 'suibian-modal']),
            Elm::switches('is_show', lang('whether_to_display'), 1)->activeValue(1)->inactiveValue(0)->inactiveText(lang('Closed'))->activeText(lang('Open')),
            Elm::number('sort', lang('sort'), 0),
            Elm::frameImage('show_img', lang('show_image'), '/' . config('admin.' . ($merId ? 'merchant' : 'admin') . '_prefix') . '/setting/uploadPicture?field=show_img&type=1')->width('896px')->height('480px')->props(['footer' => false])->modal(['modal' => false, 'custom-class' => 'suibian-modal']),
            Elm::switches('home_show', lang('home_show'), 1)->activeValue(1)->inactiveValue(0)->inactiveText(lang('Closed'))->activeText(lang('Open')),
        ]);

        return $form->setTitle(is_null($id) ? lang('Add_category') : lang('Edit_category'))->formData($formData);
    }

    /**
     * @param int $merId
     * @param $id
     * @return Form
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @throws FormBuilderException
     * @author xaboy
     * @day 2020-04-20
     */
    public function updateForm(int $merId, $id)
    {
        return $this->form($merId, $id, $this->dao->get($id, $merId)->toArray());
    }


    /**
     * @Author:Qinii
     * @Date: 2020/5/16
     * @return mixed
     */
    public function getList($status = null,$lang='chinese')
    {
        $menus = $this->dao->getAllOptions(0,$status,null,$lang);
        $menus = formatCascaderData($menus, 'cate_name', 3);
        return $menus;
    }

    /**
     * @Author:Qinii
     * @Date: 2020/5/18
     * @return mixed
     */
    public function getBrandList($lang='chinese')
    {
        $field = '*';
        if($lang != 'chinese'){
            $field = '*,brand_name_spanish as brand_name';
        }
        return app()->make(StoreBrandRepository::class)->getAll();
    }

    /**
     * 检测是否超过最低等级限制
     * @param int $id
     * @param int $level
     * @return bool
     * @author Qinii
     */
    public function checkLevel(int $id,int $level = 0, $merId = null)
    {
        $check = $this->getLevelById($id);
        if($level)
            $check = $level;
        return ($check < $this->dao->getMaxLevel($merId)) ? true : false;
    }

    public function getPathName(int $id){
        $path = $this->dao->getPathById($id);
        $path .= $id;
        $ids = array_filter(explode('/',$path));
        $data = $this->dao->getInList($ids);
        $res = [];
        $lang = get_multi_lang();
        $file = '';
        if (strcmp($lang,'chinese') != 0){
            $file = '_'.$lang;
        }
        foreach ($data as $v){
            $res[$v['level']] = $v["cate_name$file"];
        }
        return $res;
    }

    public function getIdPathName(int $id){
        $path = $this->dao->getPathById($id);
        $path .= $id;
        $ids = array_filter(explode('/',$path));
        $data = $this->dao->getInList($ids);
        $res = [];
        $lang = get_multi_lang();
        $file = '';
        if (strcmp($lang,'chinese') != 0){
            $file = '_'.$lang;
        }
        foreach ($data as $v){
            $res[$v['level']] = ['cate_id'=>$v['store_category_id'],'title'=>$v["cate_name$file"]];
        }
        return $res;
    }

    public function getIdPathCateName(int $id){
        $path = $this->dao->getPathById($id);
        $path .= $id;
        $ids = array_filter(explode('/',$path));
        $data = $this->dao->getInList($ids);
        $res = [];
        foreach ($data as $v){
            $res[$v['level']] = $v["cate_name_spanish"];
        }
        return implode(' > ',$res);
    }

    public function getOne($id)
    {
        $data = ($this->dao->getWhere([$this->dao->getPk() => $id]));
        return $data;
    }

    public function getCatePid($cate_id){
        return $this->dao->getPid($cate_id);
    }

    public function getAllList(){
        return $this->dao->getAllOptions(0,1,null,'spanish');
    }

    public function getMerCategoryList(){
        return $this->dao->getMerCategoryList();
    }

    public function getAllCount(){
        return $this->dao->getWhere(['is_show' => 1,'mer_id'=>0,'home_show'=>1])->count();
    }

    public function getMerAllCount(){
        return $this->dao->getWhere(['is_show' => 1,'home_show'=>1])->where('mer_id','>',0)->count();
    }
}
