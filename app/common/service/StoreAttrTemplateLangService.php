<?php


namespace app\common\service;


use think\facade\Db;

class StoreAttrTemplateLangService
{


    public static function getList(int $merId, array $where, int $page, int $limit, string $lang)
    {
        return Db::table('eb_store_attr_template_lang')
            ->field("attr_template_id, template_name_$lang as template_name, template_value_$lang as template_name")
            ->page($page, $limit)
            ->where($where)
            ->where('mer_id', $merId)
            ->json(['template_name'])
            ->select();
    }

    public function checkData(array $data)
    {

    }

    public static function insert(array $data)
    {
        return Db::table('eb_store_attr_template_lang')
            ->insert([
            'attr_template_id' => isset($data['attr_template_id']) ? $data['attr_template_id'] : "",
            'mer_id' => $data['mer_id'],
            'template_name_english' => isset($data['template_name_english']) ? $data['template_name_english'] : '',
            'template_name_spanish' => isset($data['template_name_spanish']) ? $data['template_name_spanish'] : '',
            'template_value_english' => isset($data['template_value_english']) ? json_encode($data['template_value_english']) : '',
            'template_value_spanish' => isset($data['template_value_spanish']) ? json_encode($data['template_value_spanish']) : '',
        ]);
    }

    public static function update(int $id, array $data)
    {
        return Db::table('eb_store_attr_template_lang')
            ->where('attr_template_id', $id)
            ->update(
                [
                    'template_name_english' => isset($data['template_name_english']) ? $data['template_name_english'] : '',
                    'template_name_spanish' => isset($data['template_name_spanish']) ? $data['template_name_spanish'] : '',
                    'template_value_english' => isset($data['template_value_english']) ? json_encode($data['template_value_english']) : '',
                    'template_value_spanish' => isset($data['template_value_spanish']) ? json_encode($data['template_value_spanish']) : '',
                ]
            );
    }
}