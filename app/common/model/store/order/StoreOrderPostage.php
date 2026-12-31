<?php


namespace app\common\model\store\order;


use app\common\model\BaseModel;

class StoreOrderPostage extends BaseModel
{

    public static function tablePk(): ?string
    {
        return 'id';
    }

    public static function tableName(): string
    {
        return 'store_order_postage';
    }


    public function orderIdGet($order_id)
    {
        return ($this->getModel())::getInstance()->where('order_id',$order_id)->find();
    }
}
