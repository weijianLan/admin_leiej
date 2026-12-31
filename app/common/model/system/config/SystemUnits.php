<?php


namespace app\common\model\system\config;

use app\common\model\BaseModel;

class SystemUnits extends BaseModel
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
        return 'units';
    }

    public function getAll($lang = 'chinese')
    {
        if (strcmp($lang,'chinese') != 0)
            $field = "id,name_$lang as name";
        else
            $field = "id,name";

        return $this->getModel()
            ->field($field)
            ->where('is_show',1)
            ->where('is_del',0)
            ->select();
    }
}
