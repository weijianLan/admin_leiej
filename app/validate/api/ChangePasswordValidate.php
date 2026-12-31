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

class ChangePasswordValidate extends Validate
{
    protected $failException = true;

    protected $rule = [
        'email' => 'require',
        'pwd' => 'require|min:6',
        'sms_code' => 'require|max:6',
    ];
    protected $message = [
        'email.require' => 'Se requiere dirección de correo electrónico',
        'pwd.require' => 'Contraseña con al menos 6 dígitos',
        'sms_code.require' => 'Se requiere código de verificación',
    ];
}
