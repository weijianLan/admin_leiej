<?php


namespace app\common\model\user;


use app\common\model\BaseModel;
use app\common\model\store\StoreCategory;
use app\common\model\system\config\SystemUnits;

class UserInquiry extends BaseModel
{
    /**
     * @return string
     * @author xaboy
     * @day 2020-03-30
     */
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
        return 'user_inquiry';
    }

    public function images()
    {
        return $this->hasMany(UserInquiryImg::class,'inquiry_id');
    }

    public function log()
    {
        return $this->hasMany(UserInquiryLog::class,'inquiry_id');
    }

    public function getUnitIdAttr($value)
    {
        return SystemUnits::getDB()->where('id',$value)->value('name');
    }

    public function getCIdAttr($value)
    {
        return StoreCategory::getDB()->where('store_category_id',$value)->value('cate_name');
    }
}