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

class UserReceiptValidate extends Validate
{
    protected $failException = true;

    protected $rule = [
        'receipt_type' => 'require|in:1,2',
        'receipt_title' => 'require',
        'receipt_title_type' => 'require|in:1,2',
        'duty_paragraph|duty_paragraph' => 'requireIf:receipt_title_type,2|alphaNum',
        'email|email' => 'requireIf:receipt_type,1',
        'bank_name|bank_name' => 'requireIf:receipt_type,2',
        'bank_code|bank_code' => 'requireIf:receipt_type,2|number',
        'address|address' => 'requireIf:receipt_type,2',
        'tel|tel' => 'requireIf:receipt_type,2',
    ];
    protected $message  =   [
        'receipt_type.require' => 'Por favor, rellene el tipo de factura',
        'receipt_title.require' => 'Por favor, rellene el encabezado de la factura',
        'receipt_title_type.require'  => 'Por favor, rellene el tipo de encabezado de la factura'
    ];

}
