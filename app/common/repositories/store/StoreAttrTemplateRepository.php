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


use app\common\dao\BaseDao;
use app\common\dao\store\StoreAttrTemplateDao;
use app\common\repositories\BaseRepository;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\exception\ValidateException;
use think\Model;

/**
 * Class StoreAttrTemplateRepository
 * @package app\common\repositories\store
 * @author xaboy
 * @day 2020-05-06
 * @mixin StoreAttrTemplateDao
 */
class StoreAttrTemplateRepository extends BaseRepository
{
    /**
     * @var StoreAttrTemplateDao
     */
    protected $dao;

    /**
     * StoreAttrTemplateRepository constructor.
     * @param StoreAttrTemplateDao $dao
     */
    public function __construct(StoreAttrTemplateDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * @param $merId
     * @param array $where
     * @param $page
     * @param $limit
     * @return array
     * @throws DbException
     * @throws DataNotFoundException
     * @throws ModelNotFoundException
     * @author xaboy
     * @day 2020-05-06
     */
    public function getList($merId, array $where, $page, $limit)
    {
        $query = $this->dao->search($merId, $where);
        $count = $query->count($this->dao->getPk());
        $lang = get_multi_lang();
        if (strcmp($lang, 'chinese') != 0) {
            $field = "attr_template_id, template_name_$lang as template_name, template_value_$lang as template_value";
        }else{
            $field = 'attr_template_id, template_name, template_value';
        }
        $field = 'attr_template_id, template_name, template_value';
        $list = $query->page($page, $limit)->field($field)->select();
        return compact('count', 'list');
    }

    /**
     * @param array $data
     * @return array
     * @author xaboy
     * @day 2020-05-06
     */
    protected function checkValue(array $data)
    {
        $arr = [];
        foreach ($data['template_value'] as $k => $value) {
            if (!is_array($value)) throw new ValidateException('规则有误');
            if (!($value['value'] ?? null)) throw new ValidateException('请输入规则名称');
            if (!($value['detail'] ?? null) || !count($value['detail'])) throw new ValidateException('请添加规则值');
            //if(in_array($value['value'],$arr)) throw new ValidateException('规格重复');
            $arr[] = $value['value'];
            //if (count($value['detail']) != count(array_unique($value['detail']))) throw new ValidateException('属性重复') ;


            if (!($value['value_english'] ?? null)) throw new ValidateException('请输入英文规则名称');
            if (!($value['detail_english'] ?? null) || !count($value['detail_english'])) throw new ValidateException('请添加英文规则值');
            //if(in_array($value['value_english'],$arr)) throw new ValidateException('英文规格重复');
            $arr[] = $value['value_english'];
            //if (count($value['detail_english']) != count(array_unique($value['detail_english']))) throw new ValidateException('英文属性重复') ;

            if (!($value['value_spanish'] ?? null)) throw new ValidateException('请输入西班牙语规则名称');
            if (!($value['detail_spanish'] ?? null) || !count($value['detail_spanish'])) throw new ValidateException('请添加西班牙语规则值');
            //if(in_array($value['value_spanish'],$arr)) throw new ValidateException('西班牙语规格重复');
            $arr[] = $value['value_spanish'];
            //if (count($value['detail_spanish']) != count(array_unique($value['detail_spanish']))) throw new ValidateException('西班牙语属性重复') ;

            $data['template_value'][$k] = [
                'value' => $value['value'],
                'detail' => $value['detail'],
                'value_english' => $value['value_english'],
                'detail_english' => $value['detail_english'],
                'value_spanish' => $value['value_spanish'],
                'detail_spanish' => $value['detail_spanish'],
            ];

        }
        return $data;
    }

    /**
     * @param array $data
     * @return BaseDao|Model
     * @author xaboy
     * @day 2020-05-06
     */
    public function create(array $data)
    {
        $data = $this->checkValue($data);
        return $this->dao->create($data);
    }

    /**
     * @param int $id
     * @param array $data
     * @return int
     * @throws DbException
     * @author xaboy
     * @day 2020-05-06
     */
    public function update(int $id, array $data)
    {
        $data = $this->checkValue($data);
        $data['template_value'] = json_encode($data['template_value']);
        return $this->dao->update($id, $data);
    }

    public function list(int $merId)
    {
        return $this->dao->getList($merId);
    }
}
