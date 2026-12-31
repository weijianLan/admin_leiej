<?php

// +----------------------------------------------------------------------
// | CRMEB [ CRMEB赋能开发者，助力企业发展 ]
// +----------------------------------------------------------------------
// | Copyright (c) 2016~2020 https://www.crmeb.com All rights reserved.
// +----------------------------------------------------------------------
// | Licensed CRMEB并不是自由软件，未经许可不能去掉CRMEB相关版权
// +----------------------------------------------------------------------
// | Author: CRMEB Team <admin@crmeb.com>
// +----------------------------------------------------------------------


namespace app\validate\api;


use think\Validate;

class BackGoodsValidate extends Validate
{
    protected $failException = true;

    protected $rule = [
        'delivery_type' => 'require',
        'delivery_id' => 'require',
        'delivery_phone' => 'require|mobile',
        'delivery_mark' => 'max:128',
        'delivery_pics' => 'array|max:9',
    ];
    protected $message = [
        'delivery_type.require' => 'Debe ser rellenado por la empresa de mensajería',
        'delivery_id.require' => 'El número de seguimiento debe rellenarse',
        'delivery_phone.require' => 'Se requiere número de contacto',
        'delivery_mark.max' => 'Los comentarios no pueden exceder las 128 palabras',
        'delivery_pics.max' => 'No más de 9 credenciales',
    ];
}
