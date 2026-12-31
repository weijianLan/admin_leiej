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

class StoreCartValidate extends Validate
{
    protected $failException = true;

    protected $rule = [
        'product_id' => 'require',
        'product_attr_unique' => 'require',
        'cart_num' => 'require|number|>:0',
    ];
    protected $message  =   [
        'product_id.require' => 'Seleccione un producto',
        'product_attr_unique.require'  => 'Las especificaciones del producto no pueden estar vacías',
        'cart_num.require'  => 'Por favor, rellene la cantidad'
    ];
}
