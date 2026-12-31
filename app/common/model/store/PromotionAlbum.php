<?php

namespace app\common\model\store;

use app\common\model\BaseModel;

class PromotionAlbum extends BaseModel
{
    public static function tablePk(): string
    {
        return 'album_id';
    }

    public static function tableName(): string
    {
        return 'promotion_album';
    }
}
