<?php


namespace app\common\model\store\order;


use app\common\model\BaseModel;

class StoreOrderClearance extends BaseModel
{
    public static function tablePk(): ?string
    {
        return 'id';
    }

    public static function tableName(): string
    {
        return 'store_order_clearance';
    }
}
