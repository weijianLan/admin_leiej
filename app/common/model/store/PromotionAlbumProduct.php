<?php

namespace app\common\model\store;

use app\common\model\BaseModel;

class PromotionAlbumProduct extends BaseModel
{
    public static function tablePk(): string
    {
        return 'album_product_id';
    }

    public static function tableName(): string
    {
        return 'promotion_album_product';
    }
}
