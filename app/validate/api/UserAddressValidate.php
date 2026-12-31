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

class UserAddressValidate extends Validate
{
    protected $failException = true;

    protected $rule = [
        'real_name' => 'require',
        'phone' => 'require|alphaDash',
        //'area' => 'require|array|min:3|checkArea',
        'detail' => 'require',
    ];
    protected $message  =   [
        'real_name.require' => 'Por favor, rellene el nombre del destinatario',
        'phone.require' => 'Por favor, rellene el número de teléfono del destinatario',
        //'area.require'  => 'Por favor, rellene la información del recibo',
        'detail.require'  => 'Por favor, rellene la dirección completa del destinatario'
    ];

    public function checkArea($list)
    {
        foreach ($list as $item) {
            if (!isset($item['name']) || !isset($item['id']))
                return 'Seleccione la dirección de envío correcta';
        }
        return true;
    }
}
