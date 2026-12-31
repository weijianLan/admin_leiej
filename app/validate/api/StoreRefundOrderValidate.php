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

class StoreRefundOrderValidate extends Validate
{
    protected $failException = true;

    protected $rule = [
       // 'type' => 'require|in:1,2',
        //'refund_type' => 'require|in:1,2',
        //'num' => 'requireIf:type,1|integer|>:0',
        //'ids' => 'require',
        'refund_message' => 'require|max:128',
        'mark' => 'max:128',
        //'refund_price' => 'require|float',
        //'pics' => 'array|max:9',
    ];
    protected $message  =   [
        //'type.require' => 'Seleccione un tipo de reembolso',
        //'refund_type.require' => 'Seleccione un método de reembolso',
        //'num.require'  => 'Por favor, rellene el número de productos',
        //'ids.require'  => 'Seleccione un artículo reembolsable',
        'refund_message.require'  => 'Por favor, rellene el motivo del reembolso',
        'mark.max'  => 'Los caracteres de la nota no pueden exceder de 128'
    ];
}
