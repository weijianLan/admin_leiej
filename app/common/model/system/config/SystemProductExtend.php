<?php


namespace app\common\model\system\config;

use app\common\model\BaseModel;

class SystemProductExtend extends BaseModel
{
    public static function tablePk(): string
    {
        return 'id';
    }

    /**
     * @return string
     * @author xaboy
     * @day 2020-03-30
     */
    public static function tableName(): string
    {
        return 'system_product_extend';
    }

    public function getAll($lang = 'chinese')
    {
        if (strcmp($lang,'chinese') != 0)
            $field = "id,title_$lang as title,content_$lang as content";
        else
            $field = "id,title,content";

        return $this->getModel()
            ->field($field)
            ->where('status',1)
            ->select();
    }
}
