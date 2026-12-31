<?php

namespace app\common\dao\store;

use app\common\dao\BaseDao;
use app\common\model\store\StoreCustomSpecTemplate;

class StoreCustomSpecTemplateDao extends BaseDao
{
    protected function getModel(): string
    {
        return StoreCustomSpecTemplate::class;
    }

    public function getList(int $merId, int $page, int $limit)
    {
        $query = StoreCustomSpecTemplate::getDB()->where('mer_id', $merId);
        $count = $query->count();
        $list = $query->order('custom_spec_template_id DESC')
            ->page($page, $limit)
            ->select();

        return compact('count', 'list');
    }

    public function getAll(int $merId)
    {
        return StoreCustomSpecTemplate::getDB()
            ->where('mer_id', $merId)
            ->field('custom_spec_template_id,template_name,other_param_value,other_param,other_param_english,other_param_spanish,other_param_or_value,other_param_or,other_param_or_english,other_param_or_spanish')
            ->order('custom_spec_template_id DESC')
            ->select();
    }

    public function getOwned(int $merId, int $id)
    {
        return StoreCustomSpecTemplate::getDB()
            ->where('mer_id', $merId)
            ->where('custom_spec_template_id', $id)
            ->find();
    }

    public function updateOwned(int $merId, int $id, array $data)
    {
        return StoreCustomSpecTemplate::getDB()
            ->where('mer_id', $merId)
            ->where('custom_spec_template_id', $id)
            ->update($data);
    }

    public function deleteOwned(int $merId, int $id)
    {
        return StoreCustomSpecTemplate::getDB()
            ->where('mer_id', $merId)
            ->where('custom_spec_template_id', $id)
            ->delete();
    }
}
