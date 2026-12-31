<?php


namespace app\common\model\system\config;

use app\common\model\BaseModel;

class SystemEmailNotice extends BaseModel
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
        return 'system_email_notice';
    }

    public function getAll()
    {
        $field = "*";
        return $this->getModel()
            ->field($field)
            ->select();
    }
}
