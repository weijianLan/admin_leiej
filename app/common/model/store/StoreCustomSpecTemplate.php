<?php

namespace app\common\model\store;

use app\common\model\BaseModel;

class StoreCustomSpecTemplate extends BaseModel
{
    public static function tablePk(): ?string
    {
        return 'custom_spec_template_id';
    }

    public static function tableName(): string
    {
        return 'store_custom_spec_template';
    }
}
