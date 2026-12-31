<?php


namespace app\common\model\store\order;


use app\common\model\BaseModel;
use app\common\model\system\config\SystemBank;

class StoreOrderOffline extends BaseModel
{
    public static function tablePk(): ?string
    {
        return 'id';
    }

    public static function tableName(): string
    {
        return 'store_order_offline';
    }

    public function bank()
    {
        return $this->hasOne(SystemBank::class,'id','bank_id');
    }
}
